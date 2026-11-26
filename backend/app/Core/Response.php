<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;

/**
 * Resposta HTTP. O backend responde apenas JSON, imagens, PDF e CSV; nunca HTML.
 */
final class Response
{
    /** Cabeçalhos de segurança enviados em toda resposta. */
    private const CABECALHOS_SEGURANCA = [
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy'        => 'no-referrer',
        'X-Frame-Options'        => 'DENY',
        'Cache-Control'          => 'no-store',
        // A API só devolve JSON/arquivos: nada nela pode rodar script ou ser embutido.
        'Content-Security-Policy'      => "default-src 'none'; frame-ancestors 'none'",
        'Cross-Origin-Resource-Policy' => 'same-origin',
    ];

    /**
     * @param int                   $status
     * @param array<string, string> $cabecalhos
     * @param string                $corpo
     * @param string|null           $arquivo Caminho de arquivo a transmitir no lugar do corpo.
     */
    private function __construct(
        private readonly int $status,
        private readonly array $cabecalhos,
        private readonly string $corpo = '',
        private readonly ?string $arquivo = null
    ) {
    }

    /**
     * Resposta de sucesso no formato { "dados": ..., "paginacao": ... }.
     *
     * @param mixed                     $dados
     * @param int                       $status
     * @param array<string, int>|null   $paginacao
     * @return self
     */
    public static function json(mixed $dados, int $status = 200, ?array $paginacao = null): self
    {
        $envelope = ['dados' => $dados];
        if ($paginacao !== null) {
            $envelope['paginacao'] = $paginacao;
        }

        return self::comJson($envelope, $status);
    }

    /**
     * Resposta de erro no formato { "erro": { codigo, mensagem, campos } }.
     *
     * @param HttpException $erro
     * @return self
     */
    public static function erro(HttpException $erro): self
    {
        $conteudo = ['codigo' => $erro->codigo, 'mensagem' => $erro->getMessage()];
        if ($erro->campos !== []) {
            $conteudo['campos'] = $erro->campos;
        }

        return self::comJson(['erro' => $conteudo], $erro->status);
    }

    /**
     * Resposta 204 sem corpo.
     *
     * @return self
     */
    public static function semConteudo(): self
    {
        return new self(204, []);
    }

    /**
     * Transmite um arquivo do disco (usado para as fotos).
     *
     * @param string $caminho Caminho absoluto já validado.
     * @param string $mime    Tipo MIME.
     * @return self
     */
    public static function arquivo(string $caminho, string $mime): self
    {
        return new self(200, [
            'Content-Type'   => $mime,
            'Content-Length' => (string) filesize($caminho),
            'Cache-Control'  => 'private, max-age=3600',
        ], '', $caminho);
    }

    /**
     * Arquivo CSV para download, compatível com o Excel em pt-BR
     * (UTF-8 com BOM e separador ";").
     *
     * @param string              $nomeArquivo Nome sugerido para download.
     * @param list<string>        $cabecalho   Títulos das colunas.
     * @param list<list<string>>  $linhas      Valores já formatados.
     * @return self
     */
    public static function csv(string $nomeArquivo, array $cabecalho, array $linhas): self
    {
        $saida = fopen('php://temp', 'r+');
        fwrite($saida, "\xEF\xBB\xBF");
        fputcsv($saida, array_map(self::neutralizarFormula(...), $cabecalho), ';', '"', '');
        foreach ($linhas as $linha) {
            fputcsv($saida, array_map(self::neutralizarFormula(...), $linha), ';', '"', '');
        }
        rewind($saida);
        $conteudo = stream_get_contents($saida) ?: '';
        fclose($saida);

        return new self(200, [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $nomeArquivo . '"',
        ], $conteudo);
    }

    /**
     * Arquivo PDF para download (relatório).
     *
     * @param string $nomeArquivo Nome sugerido para download.
     * @param string $conteudo    Conteúdo binário do PDF.
     * @return self
     */
    public static function pdf(string $nomeArquivo, string $conteudo): self
    {
        return new self(200, [
            'Content-Type'        => 'application/pdf',
            'Content-Length'      => (string) strlen($conteudo),
            'Content-Disposition' => 'attachment; filename="' . $nomeArquivo . '"',
        ], $conteudo);
    }

    /**
     * Impede que o Excel/LibreOffice execute como fórmula um texto digitado
     * pelo cidadão (ex.: "=HYPERLINK(...)" no ponto de referência), prefixando
     * um apóstrofo. Números como "-26.17" (latitude) continuam intactos.
     *
     * @param string $valor
     * @return string
     */
    private static function neutralizarFormula(string $valor): string
    {
        if ($valor === '' || is_numeric($valor) || !in_array($valor[0], ['=', '+', '-', '@', "\t", "\r", "\n"], true)) {
            return $valor;
        }

        return "'" . $valor;
    }

    /**
     * @param array<string, mixed> $conteudo
     * @param int                  $status
     * @return self
     */
    private static function comJson(array $conteudo, int $status): self
    {
        $json = json_encode(
            $conteudo,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );

        return new self($status, ['Content-Type' => 'application/json; charset=utf-8'], $json);
    }

    /**
     * Envia status, cabeçalhos e corpo ao navegador.
     */
    public function enviar(): void
    {
        http_response_code($this->status);
        // Não divulgar a versão do PHP (facilita a busca por falhas conhecidas).
        header_remove('X-Powered-By');

        foreach (array_merge(self::CABECALHOS_SEGURANCA, $this->cabecalhos) as $nome => $valor) {
            header($nome . ': ' . $valor);
        }

        if ($this->arquivo !== null) {
            readfile($this->arquivo);
            return;
        }

        echo $this->corpo;
    }
}
