<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

/**
 * Usuário autenticado sem permissão para a ação (HTTP 403).
 */
final class ProibidoException extends HttpException
{
    /**
     * @param string $mensagem
     */
    public function __construct(string $mensagem = 'Seu perfil não tem permissão para esta ação.')
    {
        parent::__construct(403, 'SEM_PERMISSAO', $mensagem);
    }
}
