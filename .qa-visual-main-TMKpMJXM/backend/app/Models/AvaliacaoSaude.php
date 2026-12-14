<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SituacaoProcedimento;

/**
 * Dados técnicos preenchidos pelo profissional de saúde em uma agressão (RN02).
 * As lesões ficam em $lesoes (tabela avaliacao_lesao).
 */
final class AvaliacaoSaude extends Modelo
{
    public int $id;
    public int $registroId;
    public bool $jaHouveAtaque;
    public SituacaoProcedimento $vacinado;
    public SituacaoProcedimento $castrado;
    public ?string $observacoes;
    public int $profissionalId;
    public string $criadoEm;
    public string $atualizadoEm;

    /** @var list<string> Valores de TipoLesao. */
    public array $lesoes = [];
}
