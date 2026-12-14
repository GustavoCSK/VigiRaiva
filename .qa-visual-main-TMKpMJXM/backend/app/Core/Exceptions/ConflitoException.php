<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

/**
 * Ação impossível no estado atual dos dados (HTTP 409).
 */
final class ConflitoException extends HttpException
{
    /**
     * @param string $mensagem
     */
    public function __construct(string $mensagem)
    {
        parent::__construct(409, 'CONFLITO', $mensagem);
    }
}
