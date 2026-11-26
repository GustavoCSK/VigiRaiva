<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Exceptions\NaoEncontradoException;
use App\Core\Exceptions\ValidacaoException;
use App\Models\RegistroFoto;
use App\Repositories\RegistroFotoRepository;
use GdImage;
use RuntimeException;
use Throwable;

/**
 * Validação, processamento e armazenamento das fotos.
 *
 * - Nome do arquivo: {protocolo}-{NN}.jpg (ex.: 0001-01.jpg).
 * - Pasta: backend/storage/fotos; o banco guarda o caminho relativo a backend/.
 * - Toda foto é reencodada em JPEG, o que remove os metadados EXIF (RN04).
 */
final class FotoService
{
    /** Limite de pixels para não estourar a memória do GD (≈ 50 megapixels). */
    private const MAX_PIXELS = 50_000_000;

    private const MEMORIA_PROCESSAMENTO = '512M';

    /**
     * @param RegistroFotoRepository $fotoRepository
     */
    public function __construct(private readonly RegistroFotoRepository $fotoRepository)
    {
    }

    /**
     * Confere os arquivos ANTES de abrir a transação, para recusar logo
     * envios inválidos.
     *
     * @param list<array{nome: string, tmp: string, erro: int, tamanho: int}> $arquivos
     * @param int $limiteQuantidade Máximo de fotos neste envio.
     * @throws ValidacaoException
     */
    public function validarArquivos(array $arquivos, int $limiteQuantidade): void
    {
        if (count($arquivos) > $limiteQuantidade) {
            throw new ValidacaoException(['fotos' => "Envie no máximo {$limiteQuantidade} fotos."]);
        }

        $tamanhoMaximo = Config::obter('fotos.tamanho_max_bytes');
        $tiposAceitos = Config::obter('fotos.tipos_aceitos');
        $megas = (int) round($tamanhoMaximo / 1024 / 1024);

        foreach ($arquivos as $posicao => $arquivo) {
            $numero = $posicao + 1;

            if (in_array($arquivo['erro'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $arquivo['tamanho'] > $tamanhoMaximo) {
                throw new ValidacaoException(['fotos' => "A foto {$numero} passa de {$megas} MB."]);
            }
            if ($arquivo['erro'] !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp'])) {
                throw new ValidacaoException(['fotos' => "Não foi possível receber a foto {$numero}. Tente novamente."]);
            }

            // O tipo é conferido pelo conteúdo do arquivo, nunca pela extensão.
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp']);
            $dimensoes = @getimagesize($arquivo['tmp']);
            if (!in_array($mime, $tiposAceitos, true) || $dimensoes === false) {
                throw new ValidacaoException(['fotos' => "A foto {$numero} não é uma imagem JPEG, PNG ou WebP válida."]);
            }
            if ($dimensoes[0] * $dimensoes[1] > self::MAX_PIXELS) {
                throw new ValidacaoException(['fotos' => "A foto {$numero} tem resolução grande demais."]);
            }
        }
    }

    /**
     * Processa e grava as fotos de um registro. Deve ser chamado dentro da
     * transação do registro.
     *
     * Em caso de falha, apaga os arquivos que ele mesmo gravou antes de
     * repassar o erro. Os caminhos gravados também são devolvidos em
     * $gravados, para que quem chamou possa limpá-los se a transação falhar
     * depois.
     *
     * @param int          $registroId
     * @param string       $protocolo
     * @param list<array{nome: string, tmp: string, erro: int, tamanho: int}> $arquivos Já validados.
     * @param list<string> $gravados Recebe os caminhos absolutos gravados.
     * @throws ValidacaoException Quando o registro excede o total de fotos.
     * @throws Throwable Repassa erros de processamento.
     */
    public function salvar(int $registroId, string $protocolo, array $arquivos, array &$gravados): void
    {
        if ($arquivos === []) {
            return;
        }

        $limiteTotal = Config::obter('fotos.max_por_registro');
        if ($this->fotoRepository->contarPorRegistro($registroId) + count($arquivos) > $limiteTotal) {
            throw new ValidacaoException(['fotos' => "Cada registro pode ter no máximo {$limiteTotal} fotos."]);
        }

        ini_set('memory_limit', self::MEMORIA_PROCESSAMENTO);
        $numero = $this->fotoRepository->reservarNumeros($registroId, count($arquivos));

        try {
            foreach ($arquivos as $arquivo) {
                $nome = sprintf('%s-%02d.jpg', $protocolo, $numero);
                [$largura, $altura] = $this->processarEGravar($arquivo['tmp'], $this->pastaAbsoluta() . '/' . $nome);
                $gravados[] = $this->pastaAbsoluta() . '/' . $nome;

                $caminhoRelativo = Config::obter('fotos.pasta_relativa') . '/' . $nome;
                $this->fotoRepository->inserir(
                    $registroId,
                    $numero,
                    $caminhoRelativo,
                    (int) filesize($this->pastaAbsoluta() . '/' . $nome),
                    $largura,
                    $altura
                );
                $numero++;
            }
        } catch (Throwable $erro) {
            $this->removerArquivos($gravados);
            throw $erro;
        }
    }

    /**
     * Apaga arquivos do disco, ignorando os que já não existem.
     *
     * @param list<string> $caminhosAbsolutos
     */
    public function removerArquivos(array $caminhosAbsolutos): void
    {
        foreach ($caminhosAbsolutos as $caminho) {
            if (is_file($caminho)) {
                unlink($caminho);
            }
        }
    }

    /**
     * Caminhos absolutos de todas as fotos de um registro.
     *
     * @param int $registroId
     * @return list<string>
     */
    public function caminhosDoRegistro(int $registroId): array
    {
        return array_map(
            fn (RegistroFoto $foto): string => $this->caminhoAbsoluto($foto),
            $this->fotoRepository->listarPorRegistro($registroId)
        );
    }

    /**
     * Ids e números das fotos de um registro (para o frontend montar a galeria).
     *
     * @param int $registroId
     * @return list<array{id: int, numero: int, nome_arquivo: string}>
     */
    public function listarDoRegistro(int $registroId): array
    {
        return array_map(static fn (RegistroFoto $foto): array => [
            'id'           => $foto->id,
            'numero'       => $foto->numero,
            'nome_arquivo' => basename($foto->caminho),
        ], $this->fotoRepository->listarPorRegistro($registroId));
    }

    /**
     * Fotos (id e número) de vários registros, agrupadas pelo id do registro.
     *
     * @param list<int> $registroIds
     * @return array<int, list<array{id: int, numero: int}>>
     */
    public function listarPorRegistros(array $registroIds): array
    {
        return $this->fotoRepository->listarPorRegistros($registroIds);
    }

    /**
     * Localiza o arquivo de uma foto, garantindo que está dentro da pasta de
     * fotos (proteção contra caminhos adulterados no banco).
     *
     * @param int $fotoId
     * @return string Caminho absoluto.
     * @throws NaoEncontradoException
     */
    public function arquivoParaDownload(int $fotoId): string
    {
        $foto = $this->fotoRepository->buscarPorId($fotoId);
        $caminho = $foto === null ? false : realpath($this->caminhoAbsoluto($foto));
        $pasta = realpath($this->pastaAbsoluta());

        if ($caminho === false || $pasta === false || !str_starts_with($caminho, $pasta . DIRECTORY_SEPARATOR)) {
            throw new NaoEncontradoException('Foto não encontrada.');
        }

        return $caminho;
    }

    /**
     * Remove uma foto (linha e arquivo).
     *
     * @param int $fotoId
     * @throws NaoEncontradoException
     */
    public function excluir(int $fotoId): void
    {
        $foto = $this->fotoRepository->buscarPorId($fotoId);
        if ($foto === null) {
            throw new NaoEncontradoException('Foto não encontrada.');
        }

        $this->fotoRepository->excluir($fotoId);
        $this->removerArquivos([$this->caminhoAbsoluto($foto)]);
    }

    /**
     * Abre a imagem, corrige a orientação, redimensiona e grava em JPEG.
     * A gravação é atômica: arquivo temporário e depois rename().
     *
     * @param string $origem  Arquivo temporário do upload.
     * @param string $destino Caminho final.
     * @return array{0: int, 1: int} Largura e altura finais.
     * @throws RuntimeException
     */
    private function processarEGravar(string $origem, string $destino): array
    {
        // Desde o PHP 8 a memória do GdImage é liberada automaticamente.
        $imagem = $this->abrir($origem);
        $imagem = $this->corrigirOrientacao($imagem, $origem);
        $imagem = $this->redimensionar($imagem);

        if (!is_dir(dirname($destino))) {
            mkdir(dirname($destino), 0775, true);
        }
        $temporario = $destino . '.tmp-' . bin2hex(random_bytes(4));
        if (!imagejpeg($imagem, $temporario, Config::obter('fotos.qualidade_jpeg'))) {
            throw new RuntimeException('Falha ao gravar a imagem.');
        }
        if (!rename($temporario, $destino)) {
            @unlink($temporario);
            throw new RuntimeException('Falha ao mover a imagem para a pasta de fotos.');
        }

        return [imagesx($imagem), imagesy($imagem)];
    }

    /**
     * @param string $arquivo
     * @return GdImage
     * @throws ValidacaoException Quando o GD não consegue ler a imagem.
     */
    private function abrir(string $arquivo): GdImage
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($arquivo);
        $imagem = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($arquivo),
            'image/png'  => @imagecreatefrompng($arquivo),
            'image/webp' => @imagecreatefromwebp($arquivo),
            default      => false,
        };

        if (!$imagem instanceof GdImage) {
            throw new ValidacaoException(['fotos' => 'Uma das fotos está corrompida ou em formato inválido.']);
        }

        return $this->achatarTransparencia($imagem);
    }

    /**
     * JPEG não tem transparência: áreas transparentes de PNG/WebP viram branco.
     *
     * @param GdImage $imagem
     * @return GdImage
     */
    private function achatarTransparencia(GdImage $imagem): GdImage
    {
        $largura = imagesx($imagem);
        $altura = imagesy($imagem);
        $fundo = imagecreatetruecolor($largura, $altura);
        imagefill($fundo, 0, 0, imagecolorallocate($fundo, 255, 255, 255));
        imagecopy($fundo, $imagem, 0, 0, 0, 0, $largura, $altura);

        return $fundo;
    }

    /**
     * Fotos de celular costumam vir "deitadas" com a rotação anotada no EXIF.
     * A rotação é aplicada aqui, antes de os metadados serem descartados.
     *
     * @param GdImage $imagem
     * @param string  $arquivo
     * @return GdImage
     */
    private function corrigirOrientacao(GdImage $imagem, string $arquivo): GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $imagem;
        }

        $exif = @exif_read_data($arquivo);
        $angulo = match ((int) ($exif['Orientation'] ?? 1)) {
            3       => 180,
            6       => -90,
            8       => 90,
            default => 0,
        };
        if ($angulo === 0) {
            return $imagem;
        }

        $girada = imagerotate($imagem, $angulo, 0);
        if ($girada === false) {
            return $imagem;
        }

        return $girada;
    }

    /**
     * Reduz para que o maior lado tenha no máximo fotos.maior_lado_px.
     * Imagens menores não são ampliadas.
     *
     * @param GdImage $imagem
     * @return GdImage
     */
    private function redimensionar(GdImage $imagem): GdImage
    {
        $largura = imagesx($imagem);
        $altura = imagesy($imagem);
        $maiorLado = Config::obter('fotos.maior_lado_px');

        if (max($largura, $altura) <= $maiorLado) {
            return $imagem;
        }

        $escala = $maiorLado / max($largura, $altura);
        $reduzida = imagescale($imagem, (int) round($largura * $escala), (int) round($altura * $escala), IMG_BICUBIC);
        if ($reduzida === false) {
            return $imagem;
        }

        return $reduzida;
    }

    /**
     * @param RegistroFoto $foto
     * @return string
     */
    private function caminhoAbsoluto(RegistroFoto $foto): string
    {
        // O banco guarda "storage/fotos/0001-01.jpg"; o arquivo é sempre
        // procurado na pasta de fotos configurada.
        return $this->pastaAbsoluta() . '/' . basename($foto->caminho);
    }

    /**
     * @return string
     */
    private function pastaAbsoluta(): string
    {
        return Config::obter('caminhos.fotos');
    }
}
