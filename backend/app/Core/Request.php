<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;
use App\Models\Usuario;

/**
 * Requisição HTTP já normalizada.
 *
 * Isola o resto da aplicação das superglobais ($_GET, $_POST, $_FILES).
 */
final class Request
{
    /** Usuário autenticado, preenchido pelo AutenticacaoMiddleware. */
    public ?Usuario $usuario = null;

    /**
     * @param string               $metodo     GET, POST, PUT, PATCH ou DELETE.
     * @param string               $caminho    Caminho sem o prefixo /api, ex.: "/registros/3".
     * @param array<string, mixed> $query      Parâmetros da query string.
     * @param array<string, mixed> $corpo      Corpo (JSON ou formulário).
     * @param array<string, mixed> $arquivos   $_FILES original.
     * @param array<string, string> $cabecalhos Cabeçalhos com nomes em minúsculas.
     */
    public function __construct(
        public readonly string $metodo,
        public readonly string $caminho,
        private readonly array $query,
        private readonly array $corpo,
        private readonly array $arquivos,
        private readonly array $cabecalhos
    ) {
    }

    /**
     * Monta a requisição a partir do ambiente do PHP.
     *
     * @return self
     * @throws HttpException 413 quando o envio ultrapassa post_max_size, 400 para JSON inválido.
     */
    public static function capturar(): self
    {
        $metodo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $caminho = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $caminho = preg_replace('#^/api#', '', $caminho) ?: '/';
        $caminho = rtrim($caminho, '/') ?: '/';

        $cabecalhos = [];
        foreach ($_SERVER as $chave => $valor) {
            if (str_starts_with($chave, 'HTTP_')) {
                $nome = strtolower(str_replace('_', '-', substr($chave, 5)));
                $cabecalhos[$nome] = (string) $valor;
            }
        }
        $tipoConteudo = strtolower($_SERVER['CONTENT_TYPE'] ?? '');

        self::verificarLimiteDeEnvio($metodo);

        return new self(
            $metodo,
            $caminho,
            $_GET,
            self::lerCorpo($tipoConteudo),
            $_FILES,
            $cabecalhos
        );
    }

    /**
     * Quando o corpo passa de post_max_size, o PHP descarta $_POST e $_FILES
     * silenciosamente. Aqui isso vira um erro claro para o usuário.
     *
     * @param string $metodo
     * @throws HttpException
     */
    private static function verificarLimiteDeEnvio(string $metodo): void
    {
        $tamanho = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($metodo === 'POST' && $tamanho > 0 && $_POST === [] && $_FILES === []
            && str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/form-data')) {
            throw new HttpException(413, 'ENVIO_GRANDE_DEMAIS', 'As fotos enviadas são grandes demais. Envie menos fotos ou imagens menores.');
        }
    }

    /**
     * @param string $tipoConteudo Cabeçalho Content-Type em minúsculas.
     * @return array<string, mixed>
     * @throws HttpException
     */
    private static function lerCorpo(string $tipoConteudo): array
    {
        if (str_contains($tipoConteudo, 'application/json')) {
            $bruto = file_get_contents('php://input') ?: '';
            if ($bruto === '') {
                return [];
            }
            $dados = json_decode($bruto, true);
            if (!is_array($dados)) {
                throw new HttpException(400, 'JSON_INVALIDO', 'O corpo da requisição não é um JSON válido.');
            }
            return $dados;
        }

        return $_POST;
    }

    /**
     * @return array<string, mixed> Parâmetros da query string.
     */
    public function query(): array
    {
        return $this->query;
    }

    /**
     * @return array<string, mixed> Corpo da requisição.
     */
    public function corpo(): array
    {
        return $this->corpo;
    }

    /**
     * Cabeçalho pelo nome (sem diferenciar maiúsculas).
     *
     * @param string $nome Ex.: "X-CSRF-Token".
     * @return string|null
     */
    public function cabecalho(string $nome): ?string
    {
        return $this->cabecalhos[strtolower($nome)] ?? null;
    }

    /**
     * Arquivos enviados em um campo múltiplo (ex.: "fotos[]"), como lista.
     *
     * O PHP organiza $_FILES por atributo (name[], tmp_name[]...). Este método
     * devolve uma lista de arquivos, cada um com suas próprias chaves.
     * Campos vazios (nenhum arquivo escolhido) são ignorados.
     *
     * @param string $campo Nome do campo sem colchetes, ex.: "fotos".
     * @return list<array{nome: string, tmp: string, erro: int, tamanho: int}>
     */
    public function arquivos(string $campo): array
    {
        $bruto = $this->arquivos[$campo] ?? null;
        if (!is_array($bruto) || !isset($bruto['tmp_name'])) {
            return [];
        }

        $lista = [];
        $tmps = (array) $bruto['tmp_name'];
        foreach ($tmps as $indice => $tmp) {
            $erro = (int) ((array) $bruto['error'])[$indice];
            if ($erro === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $lista[] = [
                'nome'    => (string) ((array) $bruto['name'])[$indice],
                'tmp'     => (string) $tmp,
                'erro'    => $erro,
                'tamanho' => (int) ((array) $bruto['size'])[$indice],
            ];
        }

        return $lista;
    }

    /**
     * Usuário autenticado. Só deve ser chamado em rotas restritas.
     *
     * @return Usuario
     * @throws \App\Core\Exceptions\NaoAutorizadoException
     */
    public function usuarioLogado(): Usuario
    {
        return $this->usuario ?? throw new \App\Core\Exceptions\NaoAutorizadoException();
    }

    /**
     * Indica se o método altera dados (exige token CSRF nas rotas restritas).
     *
     * @return bool
     */
    public function alteraDados(): bool
    {
        return in_array($this->metodo, ['POST', 'PUT', 'PATCH', 'DELETE'], true);
    }
}
