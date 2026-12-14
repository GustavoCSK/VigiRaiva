<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Session;

/**
 * Exige o cabeçalho X-CSRF-Token igual ao token da sessão em toda rota
 * restrita que altera dados.
 */
final class CsrfMiddleware
{
    public const CHAVE_TOKEN = 'csrf_token';

    /**
     * Gera (uma vez por sessão) e devolve o token CSRF.
     *
     * @return string
     */
    public static function tokenDaSessao(): string
    {
        $token = Session::obter(self::CHAVE_TOKEN);
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            Session::definir(self::CHAVE_TOKEN, $token);
        }

        return $token;
    }

    /**
     * @param Request $request
     * @throws HttpException 403 quando o token falta ou não confere.
     */
    public function processar(Request $request): void
    {
        $esperado = Session::obter(self::CHAVE_TOKEN);
        $recebido = $request->cabecalho('X-CSRF-Token') ?? '';

        if (!is_string($esperado) || !hash_equals($esperado, $recebido)) {
            throw new HttpException(403, 'CSRF_INVALIDO', 'Sessão inválida. Recarregue a página e tente novamente.');
        }
    }
}
