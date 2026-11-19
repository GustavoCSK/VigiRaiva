<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Situação de vacinação, castração e recolhimento (RN10).
 */
enum SituacaoProcedimento: string
{
    use EnumComRotulo;

    case Sim = 'sim';
    case Nao = 'nao';
    case EmAndamento = 'em_andamento';

    /**
     * @return string
     */
    public function rotulo(): string
    {
        return match ($this) {
            self::Sim         => 'Sim',
            self::Nao         => 'Não',
            self::EmAndamento => 'Em andamento',
        };
    }
}
