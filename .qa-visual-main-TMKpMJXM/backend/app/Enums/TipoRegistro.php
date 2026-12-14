<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Tipo do registro escolhido na página pública.
 */
enum TipoRegistro: string
{
    use EnumComRotulo;

    case Avistamento = 'avistamento';
    case Agressao = 'agressao';

    /**
     * @return string
     */
    public function rotulo(): string
    {
        return match ($this) {
            self::Avistamento => 'Avistamento',
            self::Agressao    => 'Agressão/mordida',
        };
    }
}
