<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Porte do cão.
 */
enum Porte: string
{
    use EnumComRotulo;

    case Pequeno = 'pequeno';
    case Medio = 'medio';
    case Grande = 'grande';

    /**
     * @return string
     */
    public function rotulo(): string
    {
        return match ($this) {
            self::Pequeno => 'Pequeno',
            self::Medio   => 'Médio',
            self::Grande  => 'Grande',
        };
    }
}
