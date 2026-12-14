<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Quem criou o registro: população (anônimo) ou usuário do painel.
 */
enum OrigemRegistro: string
{
    use EnumComRotulo;

    case Publico = 'publico';
    case Interno = 'interno';

    /**
     * @return string
     */
    public function rotulo(): string
    {
        return match ($this) {
            self::Publico => 'População',
            self::Interno => 'Equipe',
        };
    }
}
