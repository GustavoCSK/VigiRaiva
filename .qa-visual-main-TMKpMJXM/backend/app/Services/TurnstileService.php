<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Exceptions\HttpException;
use JsonException;

/**
 * Verificação anti-robô do Cloudflare Turnstile no formulário público e no
 * login da equipe.
 *
 * Fica desligada enquanto as chaves não forem configuradas (variáveis de
 * ambiente VIGIRAIVA_TURNSTILE_SITE_KEY e VIGIRAIVA_TURNSTILE_SECRET_KEY).
 * RN04: o endereço de internet do cidadão NÃO é enviado ao Cloudflare
 * (o campo opcional "remoteip" da API fica de fora).
 */
final class TurnstileService
{
    /** Nome do campo que o widget do Turnstile acrescenta ao formulário. */
    public const CAMPO = 'cf-turnstile-response';
    private const TAMANHO_MAX_TOKEN = 2048;

    /**
     * @return bool Verdadeiro quando as duas chaves estão configuradas.
     */
    public function ativo(): bool
    {
        return Config::obter('turnstile.site_key') !== '' && Config::obter('turnstile.secret_key') !== '';
    }

    /**
     * Chave pública que o frontend usa para mostrar o widget.
     *
     * @return string|null null quando a verificação está desligada.
     */
    public function chaveDoSite(): ?string
    {
        return $this->ativo() ? Config::obter('turnstile.site_key') : null;
    }

    /**
     * Confere o token do widget junto ao Cloudflare. Sem chaves configuradas,
     * não faz nada.
     *
     * @param array<string, mixed> $dados Corpo da requisição.
     * @throws HttpException 400 quando o token falta, é inválido ou o Cloudflare não responde.
     */
    public function verificar(array $dados): void
    {
        if (!$this->ativo()) {
            return;
        }

        $token = $dados[self::CAMPO] ?? '';
        if (!is_string($token) || $token === '' || strlen($token) > self::TAMANHO_MAX_TOKEN) {
            throw $this->falha('Confirme a verificação "Não sou um robô" antes de enviar.');
        }

        $resposta = $this->consultar($token);
        if (($resposta['success'] ?? false) !== true) {
            throw $this->falha('A verificação "Não sou um robô" expirou ou não foi aceita. Faça a verificação de novo e envie.');
        }
    }

    /**
     * Chama a API siteverify do Cloudflare.
     *
     * @param string $token
     * @return array<string, mixed> Resposta decodificada ([] em caso de falha).
     */
    private function consultar(string $token): array
    {
        $contexto = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => "Content-Type: application/x-www-form-urlencoded\r\nAccept: application/json\r\n",
                'content'       => http_build_query([
                    'secret'   => Config::obter('turnstile.secret_key'),
                    'response' => $token,
                ]),
                'timeout'       => Config::obter('turnstile.tempo_limite_segundos'),
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ],
        ]);

        try {
            $corpo = file_get_contents(Config::obter('turnstile.url_verificacao'), false, $contexto);
        } catch (\Throwable) {
            // Sem resposta do Cloudflare: recusa (falha fechada) em vez de deixar passar.
            throw $this->falha('Não foi possível confirmar a verificação anti-robô agora. Tente de novo em instantes.');
        }

        try {
            $resposta = json_decode((string) $corpo, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($resposta) ? $resposta : [];
    }

    /**
     * @param string $mensagem
     * @return HttpException
     */
    private function falha(string $mensagem): HttpException
    {
        return new HttpException(400, 'VERIFICACAO_ROBO', $mensagem);
    }
}
