<?php
declare(strict_types=1);
namespace VigiRaiva\Services;

use PDO;
use VigiRaiva\Support\{ApiError, SimplePdf};

final class ReportService
{
    public function __construct(private PDO $db, private StaffService $staff, private ?string $backendRoot = null)
    {
        $this->backendRoot ??= dirname(__DIR__, 2);
    }

    /**
     * Catálogo de seleção de exportação (ALT-05). IDs estáveis; toda seleção
     * é opt-in (P-04: nenhum item marcado por padrão).
     *
     * @return list<array{id:string,label:string,default:bool,permission?:string}>
     */
    public static function catalogo(): array
    {
        return [
            ['id' => 'resumo', 'label' => 'Resumo do período', 'default' => false],
            ['id' => 'campos_basicos', 'label' => 'Campos básicos', 'default' => false],
            ['id' => 'mapa', 'label' => 'Mapa de ocorrências', 'default' => false],
            ['id' => 'fotos', 'label' => 'Fotos', 'default' => false],
            ['id' => 'dados_pessoais', 'label' => 'Dados pessoais (contato)', 'default' => false, 'permission' => 'dados_pessoais_exportar'],
        ];
    }

    /**
     * Valida e normaliza o corpo da requisição de exportação (ALT-05).
     *
     * - `selecao` deve conter apenas IDs do catálogo (caso contrário 422).
     * - `campos` só é aceito quando `campos_basicos` está selecionado (422 caso contrário).
     * - Mapeia IDs para as flags de geração usadas por `generate()`.
     *
     * @return array{selecao:list<string>,filtros:array,campos?:array,incluir_fotos?:bool,incluir_mapa?:bool,incluir_dados_pessoais?:bool}
     */
    public static function selecao(array $request): array
    {
        $selecao = $request['selecao'] ?? [];
        if (!is_array($selecao)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Seleção inválida', ['selecao' => 'Informe uma lista de IDs']);
        }
        $known = array_column(self::catalogo(), 'id');
        $invalidos = array_values(array_diff($selecao, $known));
        if ($invalidos) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Seleção contém IDs não reconhecidos', ['selecao' => 'Use apenas IDs do catálogo: ' . implode(', ', $known)]);
        }

        $normalized = $request;
        $normalized['selecao'] = array_values($selecao);

        // `campos` só faz sentido quando `campos_basicos` está selecionado.
        if (isset($request['campos']) && !in_array('campos_basicos', $selecao, true)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'campos só é permitido quando campos_basicos está selecionado', ['campos' => 'Remova campos ou selecione campos_basicos']);
        }

        $flags = [];
        foreach ($selecao as $id) {
            match ($id) {
                'fotos' => $flags['incluir_fotos'] = true,
                'mapa' => $flags['incluir_mapa'] = true,
                'dados_pessoais' => $flags['incluir_dados_pessoais'] = true,
                'campos_basicos' => $flags['campos_basicos'] = true,
                default => null,
            };
        }
        $normalized = array_merge($normalized, $flags);
        return $normalized;
    }

    public function generate(array $request, ?int $user = null): string
    {
        $filters = $request['filtros'] ?? [];
        if (!is_array($filters)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Filtros inválidos');
        }
        $allowed = ['protocolo', 'tipo', 'data', 'local', 'andamento', 'caracteristicas', 'animal'];
        $fields = $request['campos'] ?? (($request['campos_basicos'] ?? false) === true ? $allowed : ['protocolo', 'tipo', 'data', 'andamento', 'animal']);
        if (!is_array($fields) || array_diff($fields, $allowed)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Campos inválidos');
        }
        $withPhotos = ($request['incluir_fotos'] ?? false) === true;
        $withMap = ($request['incluir_mapa'] ?? false) === true;
        $withPersonal = ($request['incluir_dados_pessoais'] ?? false) === true;
        $this->db->beginTransaction();
        try {
            $filter = $this->staff->filters($filters);
            $from = ' FROM ocorrencias o JOIN animais a ON a.id=o.animal_id' . $filter['sql'];
            $stmt = $this->db->prepare('SELECT COUNT(*)' . $from);
            $stmt->execute($filter['params']);
            if ((int) $stmt->fetchColumn() > self::limit('REPORT_MAX_OCCURRENCES', 500, 100000)) {
                throw new ApiError(422, 'REPORT_TOO_LARGE', 'Muitas ocorrências; refine os filtros', ['filtros' => 'Reduza o conjunto de ocorrências']);
            }
            $photos = [];
            if ($withPhotos) {
                $photoFrom = ' FROM fotos f JOIN ocorrencias o ON o.id=f.ocorrencia_id JOIN animais a ON a.id=o.animal_id' . $filter['sql'];
                $stmt = $this->db->prepare('SELECT COUNT(*)' . $photoFrom);
                $stmt->execute($filter['params']);
                if ((int) $stmt->fetchColumn() > self::limit('REPORT_MAX_PHOTOS', 50, 10000)) {
                    throw new ApiError(422, 'REPORT_TOO_LARGE', 'Muitas fotos; refine os filtros', ['filtros' => 'Reduza o conjunto de fotos']);
                }
                $stmt = $this->db->prepare('SELECT f.ocorrencia_id,f.caminho' . $photoFrom . ' ORDER BY o.id,f.sequencia');
                $stmt->execute($filter['params']);
                $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $bytes = 0;
                $pixels = 0;
                foreach ($photos as $photo) {
                    $path = $this->photoPath($photo['caminho']);
                    $size = @filesize($path);
                    $dimensions = @getimagesize($path);
                    if ($size === false || !$dimensions) {
                        throw new ApiError(503, 'IMAGE_UNAVAILABLE', 'Foto do relatório indisponível');
                    }
                    $bytes += $size;
                    $pixels += $dimensions[0] * $dimensions[1];
                    if ($bytes > self::limit('REPORT_MAX_PHOTO_BYTES', 16777216, 1073741824) || $pixels > self::limit('REPORT_MAX_PHOTO_PIXELS', 8000000, 100000000)) {
                        throw new ApiError(422, 'REPORT_TOO_LARGE', 'Fotos excedem o volume permitido; refine os filtros', ['filtros' => 'Reduza o conjunto de fotos']);
                    }
                }
            }
            $stmt = $this->db->prepare('SELECT o.*,a.codigo animal_codigo' . $from . ' ORDER BY o.id');
            $stmt->execute($filter['params']);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($user !== null) {
                $withPersonal = ($request['incluir_dados_pessoais'] ?? false) === true;
                $this->db->prepare('INSERT INTO exportacoes (autor_id,data,incluir_dados_pessoais,total_ocorrencias,filtros_sha256) VALUES (?,?,?,?,?)')
                    ->execute([$user, gmdate('Y-m-d\TH:i:s\Z'), $withPersonal ? 1 : 0, count($rows), hash('sha256', json_encode($filters, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR))]);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        $pdf = new SimplePdf();
        $pdf->page();
        $pdf->text(40, 790, 'VigiRaiva - Canoinhas, SC', 17);
        $pdf->text(40, 767, 'Gerado em ' . gmdate('Y-m-d H:i') . ' UTC', 10);
        $pdf->text(40, 749, 'Filtros: ' . substr(json_encode($filters, JSON_UNESCAPED_UNICODE), 0, 100), 9);
        $pdf->text(40, 731, 'Total: ' . count($rows), 11);
        $y = 706;
        foreach ($rows as $row) {
            if ($y < 65) {
                $pdf->page();
                $y = 790;
            }
            $parts = [];
            if (in_array('protocolo', $fields, true)) {
                $parts[] = $row['protocolo'];
            }
            if (in_array('tipo', $fields, true)) {
                $parts[] = $row['categoria'] . ($row['contato'] ? '/' . $row['contato'] : '');
            }
            if (in_array('data', $fields, true)) {
                $parts[] = substr($row['enviada_em'], 0, 10);
            }
            if (in_array('andamento', $fields, true)) {
                $parts[] = $row['andamento'];
            }
            if (in_array('animal', $fields, true)) {
                $parts[] = $row['animal_codigo'];
            }
            $pdf->text(40, $y, substr(implode(' | ', $parts), 0, 105), 9);
            $y -= 14;
            $detail = [];
            if (in_array('local', $fields, true)) {
                $detail[] = 'Local: ' . $row['latitude'] . ', ' . $row['longitude'];
            }
            if (in_array('caracteristicas', $fields, true)) {
                $detail[] = 'Porte: ' . $row['porte'] . '; agressivo: ' . ($row['agressivo'] ? 'sim' : 'nao') . '; saude: ' . $row['saude'];
            }
            if ($withPersonal && $row['categoria'] === 'ataque') {
                $detail[] = 'Contato: ' . ($row['nome'] ?: '-') . ' / ' . ($row['telefone'] ?: '-') . ' / ' . ($row['cpf'] ?: '-');
            }
            foreach ($detail as $line) {
                $pdf->text(55, $y, substr($line, 0, 110), 8);
                $y -= 12;
            }
            $y -= 5;
        }
        if ($withMap) {
            $pdf->page();
            $pdf->text(40, 790, 'Mapa de pontos - Canoinhas', 15);
            $feature = json_decode(file_get_contents(dirname(__DIR__, 2) . '/database/boundaries/canoinhas-ciga.geojson'), true, 512, JSON_THROW_ON_ERROR);
            $rings = $feature['geometry']['coordinates'];
            $xs = array_column($rings[0], 0);
            $ys = array_column($rings[0], 1);
            $minLon = min($xs);
            $maxLon = max($xs);
            $minLat = min($ys);
            $maxLat = max($ys);
            $scale = min(450 / ($maxLon - $minLon), 570 / ($maxLat - $minLat));
            $project = static fn(float $lon, float $lat) => [70 + ($lon - $minLon) * $scale, 150 + ($lat - $minLat) * $scale];
            foreach ($rings as $ring) {
                for ($i = 1, $n = count($ring); $i < $n; $i++) {
                    [$x1, $y1] = $project((float) $ring[$i - 1][0], (float) $ring[$i - 1][1]);
                    [$x2, $y2] = $project((float) $ring[$i][0], (float) $ring[$i][1]);
                    $pdf->line($x1, $y1, $x2, $y2);
                }
            }
            foreach ($rows as $row) {
                [$x, $y] = $project((float) $row['longitude'], (float) $row['latitude']);
                $pdf->line($x - 3, $y, $x + 3, $y);
                $pdf->line($x, $y - 3, $x, $y + 3);
            }
            $pdf->text(40, 120, 'Contorno: CigaGEO Canoinhas. Cruzes: ocorrencias filtradas.', 9);
            $pdf->text(40, 105, 'Base de ruas nao incluida. Total de pontos: ' . count($rows), 9);
        }
        if ($withPhotos) {
            foreach ($photos as $photo) {
                $path = $this->photoPath($photo['caminho']);
                $pdf->page();
                $pdf->text(40, 790, 'Foto da ocorrencia ' . $photo['ocorrencia_id'], 14);
                $size = getimagesize($path);
                $ratio = min(510 / $size[0], 680 / $size[1]);
                $width = $size[0] * $ratio;
                $height = $size[1] * $ratio;
                $pdf->image(40, 770 - $height, $width, $height, $path);
            }
        }
        return $pdf->output();
    }

    private static function limit(string $key, int $default, int $maximum): int
    {
        $value = config($key, (string) $default);
        return max(1, min($maximum, filter_var($value, FILTER_VALIDATE_INT) ?: $default));
    }

    private function photoPath(string $relative): string
    {
        if (!preg_match('~^storage/uploads/ocorrencias/[0-9]+-[0-9]+\.webp$~', $relative)) {
            throw new ApiError(503, 'IMAGE_UNAVAILABLE', 'Foto do relatório indisponível');
        }
        $root = realpath($this->backendRoot . '/storage/uploads/ocorrencias');
        $path = realpath($this->backendRoot . '/' . $relative);
        if (!$root || !$path || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path)) {
            throw new ApiError(503, 'IMAGE_UNAVAILABLE', 'Foto do relatório indisponível');
        }
        return $path;
    }

    public function send(array $request, int $user): void
    {
        $pdf = $this->generate($request, $user);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="vigiraiva-relatorio.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }
}
