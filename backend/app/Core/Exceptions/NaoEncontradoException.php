<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

/**
 * Recurso inexistente (HTTP 404).
 */
final class NaoEncontradoException extends HttpException
{
    /**
     * @param string $mensagem
     */
    public function __construct(string $mensagem = 'Item não encontrado.')
    {
        parent::__construct(404, 'NAO_ENCONTRADO', $mensagem);
    }
}
