<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

/**
 * Dados de entrada inválidos (HTTP 422).
 */
final class ValidacaoException extends HttpException
{
    /**
     * @param array<string, string> $campos   Mensagem de erro por campo.
     * @param string                $mensagem Mensagem geral.
     */
    public function __construct(array $campos, string $mensagem = 'Verifique os campos destacados.')
    {
        parent::__construct(422, 'VALIDACAO', $mensagem, $campos);
    }
}
