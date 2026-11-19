<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Acesso à tabela tentativa_login (falhas de login recentes, por e-mail).
 */
final class TentativaLoginRepository
{
    /**
     * @param PDO $pdo
     */
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param string $chave  Hash do e-mail.
     * @param int    $desde  Timestamp Unix; conta só as falhas a partir dele.
     * @return int
     */
    public function contarDesde(string $chave, int $desde): int
    {
        $consulta = $this->pdo->prepare('SELECT COUNT(*) FROM tentativa_login WHERE chave = ? AND criado_em >= ?');
        $consulta->execute([$chave, $desde]);

        return (int) $consulta->fetchColumn();
    }

    /**
     * Registra uma falha e apaga as antigas demais para contar.
     *
     * @param string $chave
     * @param int    $agora      Timestamp Unix.
     * @param int    $expiraEm   Falhas anteriores a este timestamp são apagadas.
     */
    public function registrar(string $chave, int $agora, int $expiraEm): void
    {
        $this->pdo->prepare('DELETE FROM tentativa_login WHERE criado_em < ?')->execute([$expiraEm]);
        $this->pdo->prepare('INSERT INTO tentativa_login (chave, criado_em) VALUES (?, ?)')->execute([$chave, $agora]);
    }

    /**
     * @param string $chave
     */
    public function limpar(string $chave): void
    {
        $this->pdo->prepare('DELETE FROM tentativa_login WHERE chave = ?')->execute([$chave]);
    }
}
