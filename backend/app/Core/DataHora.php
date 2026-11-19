<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;

/**
 * Utilitário de datas no formato usado pelo banco (YYYY-MM-DD HH:MM:SS,
 * fuso America/Sao_Paulo, spec 5.1).
 */
final class DataHora
{
    public const FORMATO_BANCO = 'Y-m-d H:i:s';

    /**
     * Momento atual no formato do banco.
     *
     * @return string
     */
    public static function agora(): string
    {
        return (new DateTimeImmutable())->format(self::FORMATO_BANCO);
    }
}
