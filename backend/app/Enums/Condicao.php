<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Condição aparente do cão.
 */
enum Condicao: string
{
    use EnumComRotulo;

    case Saudavel = 'saudavel';
    case Emagrecido = 'emagrecido';
    case Machucado = 'machucado';

    /**
     * @return string
     */
    public function rotulo(): string
    {
        return match ($this) {
            self::Saudavel   => 'Aparentemente saudável',
            self::Emagrecido => 'Emagrecido',
            self::Machucado  => 'Machucado',
        };
    }
}
