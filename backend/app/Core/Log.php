<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Log de erros da aplicação.
 *
 * Aplica RN04: grava apenas a exceção e a rota. Nunca grava IP, cabeçalhos
 * nem o corpo da requisição.
 */
final class Log
{
    /**
     * Registra uma exceção não tratada.
     *
     * @param Throwable $erro Exceção capturada.
     * @param string    $rota Caminho da rota, ex.: "/registros/10".
     */
    public static function erro(Throwable $erro, string $rota): void
    {
        $pasta = Config::obter('caminhos.logs');
        if (!is_dir($pasta)) {
            mkdir($pasta, 0775, true);
        }

        $linha = sprintf(
            "[%s] %s: %s em %s:%d (rota %s)\n%s\n\n",
            DataHora::agora(),
            $erro::class,
            $erro->getMessage(),
            $erro->getFile(),
            $erro->getLine(),
            $rota,
            $erro->getTraceAsString()
        );

        file_put_contents($pasta . '/erros.log', $linha, FILE_APPEND | LOCK_EX);
    }
}
