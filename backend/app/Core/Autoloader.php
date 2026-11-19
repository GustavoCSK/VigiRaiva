<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Autoloader PSR-4 mínimo: o namespace App\ corresponde à pasta backend/app/.
 *
 * Substitui o Composer, que não é usado no projeto (spec, seção 1).
 */
final class Autoloader
{
    private const PREFIXO = 'App\\';

    /**
     * Registra o autoloader na SPL.
     *
     * @param string $pastaBase Caminho absoluto da pasta backend/app.
     */
    public static function registrar(string $pastaBase): void
    {
        spl_autoload_register(static function (string $classe) use ($pastaBase): void {
            if (!str_starts_with($classe, self::PREFIXO)) {
                return;
            }

            $relativo = substr($classe, strlen(self::PREFIXO));
            $arquivo = $pastaBase . '/' . str_replace('\\', '/', $relativo) . '.php';

            if (is_file($arquivo)) {
                require $arquivo;
            }
        });
    }
}
