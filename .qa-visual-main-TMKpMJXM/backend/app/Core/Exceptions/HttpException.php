<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

use RuntimeException;

/**
 * Erro que deve virar uma resposta HTTP com status e código próprios.
 *
 * É convertido em JSON em um único lugar (App\Core\Aplicacao).
 */
class HttpException extends RuntimeException
{
    /**
     * @param int                   $status   Código HTTP.
     * @param string                $codigo   Código estável para o frontend, ex.: "VALIDACAO".
     * @param string                $mensagem Mensagem legível em português.
     * @param array<string, string> $campos   Erros por campo (opcional).
     */
    public function __construct(
        public readonly int $status,
        public readonly string $codigo,
        string $mensagem,
        public readonly array $campos = []
    ) {
        parent::__construct($mensagem);
    }
}
