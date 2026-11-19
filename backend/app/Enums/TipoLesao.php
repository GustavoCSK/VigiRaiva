<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Características das lesões, marcadas só pelo profissional de saúde (RN02).
 */
enum TipoLesao: string
{
    use EnumComRotulo;

    case Profundo = 'profundo';
    case Corte = 'corte';
    case Lacerado = 'lacerado';
    case Arranhao = 'arranhao';
    case Lambedura = 'lambedura';
    case Perfurante = 'perfurante';

    /**
     * @return string
     */
    public function rotulo(): string
    {
        return match ($this) {
            self::Profundo   => 'Profundo',
            self::Corte      => 'Corte',
            self::Lacerado   => 'Lacerado',
            self::Arranhao   => 'Arranhão',
            self::Lambedura  => 'Lambedura',
            self::Perfurante => 'Perfurante',
        };
    }
}
