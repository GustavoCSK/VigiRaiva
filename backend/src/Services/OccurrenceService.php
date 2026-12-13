<?php
declare(strict_types=1);
namespace VigiRaiva\Services;

use PDO;
use VigiRaiva\Services\AlertService;
use VigiRaiva\Support\ApiError;
use VigiRaiva\Support\Boundary;
use VigiRaiva\Support\Territory;
use VigiRaiva\Support\UploadGuard;

final class OccurrenceService
{
    public function __construct(private PDO $db, private Boundary $boundary, private string $backendRoot, private ?\Closure $afterPhotoMove = null)
    {
    }

    /** @param array<string,mixed> $input @param array<int,array<string,mixed>> $files */
    public function create(array $input, array $files, string $key): array
    {
        $lock = UploadGuard::acquire($this->backendRoot);
        try {
            UploadGuard::inspect($this->db, $this->backendRoot, true);
            return $this->createLocked($input, $files, $key);
        } finally {
            UploadGuard::release($lock);
        }
    }

    private function createLocked(array $input, array $files, string $key): array
    {
        if (!preg_match('/^[A-Za-z0-9-]{16,128}$/', $key)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Chave de envio inválida', ['Idempotency-Key' => 'Informe uma chave estável']);
        }
        $data = $this->validate($input);
        if (count($files) > 5) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Fotos excedem o limite', ['fotos' => 'Máximo de cinco']);
        }
        $digestParts = [];
        $converted = [];
        foreach ($files as $file) {
            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || !is_file($file['tmp_name'] ?? '')) {
                throw new ApiError(422, 'VALIDATION_ERROR', 'Foto inválida', ['fotos' => 'Falha no envio']);
            }
            $digestParts[] = hash_file('sha256', $file['tmp_name']);
        }
        $digest = hash('sha256', json_encode([$data, $digestParts], JSON_THROW_ON_ERROR));
        $existing = $this->findKey($key);
        if ($existing) {
            return $this->replay($existing, $digest);
        }
        $moved = [];
        try {
            foreach ($files as $file) {
                $converted[] = $this->convert($file);
            }
            $this->db->beginTransaction();
            $existing = $this->findKey($key);
            if ($existing) {
                $this->db->rollBack();
                return $this->replay($existing, $digest);
            }
            $this->db->exec('INSERT INTO animais DEFAULT VALUES');
            $animalId = (int) $this->db->lastInsertId();
            $animalCode = sprintf('AN-%06d', $animalId);
            $this->db->prepare('UPDATE animais SET codigo=? WHERE id=?')->execute([$animalCode, $animalId]);
            $data['animal_id'] = $animalId;
            $data['enviada_em'] = \VigiRaiva\Support\Clock::now();
            $columns = array_keys($data);
            $sql = 'INSERT INTO ocorrencias (' . implode(',', $columns) . ') VALUES (' . implode(',', array_fill(0, count($columns), '?')) . ')';
            $this->db->prepare($sql)->execute(array_values($data));
            $id = (int) $this->db->lastInsertId();
            $protocol = sprintf('OC-%06d', $id);
            $this->db->prepare('UPDATE ocorrencias SET protocolo=? WHERE id=?')->execute([$protocol, $id]);
            $dir = $this->backendRoot . '/storage/uploads/ocorrencias';
            if (!is_dir($dir)) {
                mkdir($dir, 0770, true);
            }
            foreach ($converted as $index => $temp) {
                $sequence = $index + 1;
                $relative = 'storage/uploads/ocorrencias/' . sprintf('%03d', $id) . '-' . $sequence . '.webp';
                $destination = $this->backendRoot . '/' . $relative;
                if (file_exists($destination) || !rename($temp, $destination)) {
                    throw new \RuntimeException('Could not store converted photo');
                }
                $moved[] = $destination;
                if ($this->afterPhotoMove !== null) {
                    ($this->afterPhotoMove)($destination);
                }
                $this->db->prepare('INSERT INTO fotos (ocorrencia_id,sequencia,caminho) VALUES (?,?,?)')->execute([$id, $sequence, $relative]);
            }
            $result = ['id' => $id, 'protocolo' => $protocol];
            if ($data['categoria'] === 'ataque') {
                (new AlertService($this->db))->ensureForOccurrence($id);
            }
            $this->db->prepare('INSERT INTO idempotencia (chave,digest,ocorrencia_id,resultado) VALUES (?,?,?,?)')->execute([$key, $digest, $id, json_encode($result)]);
            $this->db->commit();
            return ['status' => 201] + $result;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            foreach ($moved as $path) {
                @unlink($path);
            }
            throw $e;
        } finally {
            foreach ($converted as $temp) {
                if (is_file($temp)) {
                    @unlink($temp);
                }
            }
        }
    }

    private function findKey(string $key): array|false
    {
        $stmt = $this->db->prepare('SELECT digest,resultado FROM idempotencia WHERE chave=?');
        $stmt->execute([$key]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function replay(array $existing, string $digest): array
    {
        if (!hash_equals($existing['digest'], $digest)) {
            throw new ApiError(409, 'IDEMPOTENCY_CONFLICT', 'Chave usada com dados diferentes');
        }
        return ['status' => 200] + json_decode($existing['resultado'], true, 512, JSON_THROW_ON_ERROR);
    }

    private function validate(array $input): array
    {
        $fields = [];
        $enum = static function (string $name, array $allowed) use ($input, &$fields): ?string {
            $value = $input[$name] ?? null;
            if (!is_string($value) || !in_array($value, $allowed, true)) {
                $fields[$name] = 'Valor inválido';
                return null;
            }
            return $value;
        };
        $type = $enum('tipo', ['mordedura', 'avistamento']);
        $source = $enum('origem_localizacao', ['gps', 'manual']);
        $size = $enum('porte', ['pequeno', 'medio', 'grande']);
        $health = $enum('saude', ['saudavel', 'emagrecido', 'machucado']);
        $boolean = static function (string $name) use ($input, &$fields): ?int {
            $value = $input[$name] ?? null;
            if (!in_array($value, ['0', '1', 0, 1], true)) {
                $fields[$name] = 'Escolha sim ou não';
                return null;
            }
            return (int) $value;
        };
        $aggressive = $boolean('agressivo');
        $group = $boolean('em_grupo');
        $lat = filter_var($input['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
        $lon = filter_var($input['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($lat === false || $lat < -90 || $lat > 90) {
            $fields['latitude'] = 'Latitude inválida';
        }
        if ($lon === false || $lon < -180 || $lon > 180) {
            $fields['longitude'] = 'Longitude inválida';
        }
        if ($lat !== false && $lon !== false && !$this->boundary->contains((float) $lat, (float) $lon)) {
            $fields['localizacao'] = 'Ponto fora de Canoinhas';
        }
        $precision = $input['precisao_m'] ?? null;
        if ($precision === '') {
            $precision = null;
        }
        if ($precision !== null && (!is_numeric($precision) || (float) $precision < 0)) {
            $fields['precisao_m'] = 'Precisão inválida';
        }
        $quantity = $input['quantidade_grupo'] ?? null;
        if ($quantity === '') {
            $quantity = null;
        }
        if ($group === 0) {
            $quantity = null;
        }
        if ($quantity !== null && (!ctype_digit((string) $quantity) || (int) $quantity < 1)) {
            $fields['quantidade_grupo'] = 'Quantidade inválida';
        }
        $name = trim((string) ($input['nome'] ?? ''));
        $phone = trim((string) ($input['telefone'] ?? ''));
        $cpf = preg_replace('/\D/', '', (string) ($input['cpf'] ?? ''));
        if ($type === 'avistamento' && (array_key_exists('nome', $input) || array_key_exists('telefone', $input) || array_key_exists('cpf', $input))) {
            $fields['contato'] = 'Dados pessoais só em mordedura';
        }
        if ($phone !== '' && !preg_match('/^[+()\d\s-]{8,20}$/', $phone)) {
            $fields['telefone'] = 'Telefone inválido';
        }
        if ($cpf !== '' && !$this->validCpf($cpf)) {
            $fields['cpf'] = 'CPF inválido';
        }
        if (strlen($name) > 200) {
            $fields['nome'] = 'Nome muito longo';
        }
        if ($fields) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Corrija os campos informados', $fields);
        }
        $territory = new Territory(dirname(__DIR__, 2) . '/database/boundaries');
        $classification = $territory->classify((float) $lat, (float) $lon);
        return ['tipo' => $type, 'categoria' => $type === 'mordedura' ? 'ataque' : 'avistamento', 'contato' => $type === 'mordedura' ? 'mordedura' : null, 'latitude' => (float) $lat, 'longitude' => (float) $lon, 'bairro_id' => $classification['bairro_id'], 'bairro_estado' => $classification['bairro_estado'], 'origem_localizacao' => $source, 'precisao_m' => $precision === null ? null : (float) $precision, 'porte' => $size, 'agressivo' => $aggressive, 'saude' => $health, 'em_grupo' => $group, 'quantidade_grupo' => $quantity === null ? null : (int) $quantity, 'nome' => $type === 'mordedura' && $name !== '' ? $name : null, 'telefone' => $type === 'mordedura' && $phone !== '' ? $phone : null, 'cpf' => $type === 'mordedura' && $cpf !== '' ? $cpf : null];
    }

    private function validCpf(string $cpf): bool
    {
        if (!preg_match('/^\d{11}$/', $cpf) || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }
        for ($length = 9; $length <= 10; $length++) {
            $sum = 0;
            for ($i = 0; $i < $length; $i++) {
                $sum += (int) $cpf[$i] * ($length + 1 - $i);
            }
            $digit = ($sum * 10) % 11;
            if ($digit === 10) {
                $digit = 0;
            }
            if ((int) $cpf[$length] !== $digit) {
                return false;
            }
        }
        return true;
    }

    private function convert(array $file): string
    {
        $path = $file['tmp_name'];
        $bytes = filesize($path);
        if ($bytes === false || $bytes > (int) (config('MAX_IMAGE_BYTES', '8388608'))) {
            throw new ApiError(413, 'IMAGE_TOO_LARGE', 'Foto excede o tamanho permitido');
        }
        $info = @getimagesize($path);
        if (!$info || $info[0] * $info[1] > (int) config('MAX_IMAGE_PIXELS', '20000000')) {
            throw new ApiError(422, 'INVALID_IMAGE', 'Dimensões de foto inválidas');
        }
        $image = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_GIF => @imagecreatefromgif($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };
        if (!$image) {
            throw new ApiError(422, 'INVALID_IMAGE', 'Formato de foto não suportado');
        }
        if ($info[2] === IMAGETYPE_JPEG) {
            $exif = @exif_read_data($path, 'IFD0', true, false);
            $orientation = $exif['IFD0']['Orientation'] ?? 1;
            $rotate = static function (\GdImage $source, int $degrees): \GdImage {
                $rotated = imagerotate($source, $degrees, 0);
                if ($rotated === false) {
                    throw new \RuntimeException('Could not normalize JPEG orientation');
                }
                return $rotated;
            };
            $flip = static function (\GdImage $source, int $mode): void {
                if (!imageflip($source, $mode)) {
                    throw new \RuntimeException('Could not normalize JPEG orientation');
                }
            };
            if (is_int($orientation)) {
                switch ($orientation) {
                    case 2:
                        $flip($image, IMG_FLIP_HORIZONTAL);
                        break;
                    case 3:
                        $image = $rotate($image, 180);
                        break;
                    case 4:
                        $flip($image, IMG_FLIP_VERTICAL);
                        break;
                    case 5:
                        $image = $rotate($image, -90);
                        $flip($image, IMG_FLIP_HORIZONTAL);
                        break;
                    case 6:
                        $image = $rotate($image, -90);
                        break;
                    case 7:
                        $image = $rotate($image, 90);
                        $flip($image, IMG_FLIP_HORIZONTAL);
                        break;
                    case 8:
                        $image = $rotate($image, 90);
                        break;
                }
            }
        }
        if (!imageistruecolor($image) && !imagepalettetotruecolor($image)) {
            throw new \RuntimeException('Could not prepare image for WebP conversion');
        }
        $tempDirectory = $this->backendRoot . '/storage/tmp';
        if (!is_dir($tempDirectory)) {
            mkdir($tempDirectory, 0770, true);
        }
        $temp = tempnam($tempDirectory, 'vigi-webp-');
        if ($temp === false || !imagewebp($image, $temp, 82)) {
            throw new \RuntimeException('WebP conversion failed');
        }
        return $temp;
    }
}
