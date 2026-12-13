<?php
declare(strict_types=1);
namespace VigiRaiva\Support;

final class Clock
{
    /** Fixed GMT-3, including the offset so older UTC records remain unambiguous. */
    public static function now(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('-03:00')))->format('Y-m-d\TH:i:sP');
    }
}
