<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

/**
 * Usuário não autenticado ou sessão expirada (HTTP 401).
 */
final class NaoAutorizadoException extends HttpException
{
    /**
     * @param string $mensagem
     */
    public function __construct(string $mensagem = 'Faça login para continuar.')
    {
        parent::__construct(401, 'NAO_AUTENTICADO', $mensagem);
    }
}
