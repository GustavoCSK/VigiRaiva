<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Condicao;
use App\Enums\Porte;
use App\Enums\SituacaoProcedimento;

/**
 * Cadastro de um cão, ao qual vários registros podem ser vinculados (RN05).
 */
final class Animal extends Modelo
{
    public int $id;
    public ?string $apelido;
    public Porte $porte;
    public Condicao $condicao;
    public bool $agressivo;
    public SituacaoProcedimento $vacinado;
    public SituacaoProcedimento $castrado;
    public SituacaoProcedimento $recolhido;
    public ?int $matilhaId;
    public ?string $observacoes;
    public int $criadoPorId;
    public string $criadoEm;
    public string $atualizadoEm;
}
