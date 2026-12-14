<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Grupo de cães que andam juntos (RN08).
 */
final class Matilha extends Modelo
{
    public int $id;
    public string $nome;
    public ?string $observacoes;
    public int $criadoPorId;
    public string $criadoEm;
    public string $atualizadoEm;
}
