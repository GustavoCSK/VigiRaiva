<?php
declare(strict_types=1);
namespace VigiRaiva\Support;

final class PasswordPolicy
{
    public static function isWellFormed(mixed $value): bool
    {
        return is_string($value)
            && !str_contains($value, "\0")
            && preg_match('//u', $value) === 1;
    }

    public static function isAcceptable(mixed $value): bool
    {
        if (!self::isWellFormed($value)) {
            return false;
        }
        $bytes = strlen($value);
        return $bytes >= 12 && $bytes <= 72;
    }
}
