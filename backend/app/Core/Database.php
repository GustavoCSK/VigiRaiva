<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use Throwable;

/**
 * Conexão única com o SQLite e controle de transações.
 */
final class Database
{
    private PDO $pdo;

    private bool $emTransacao = false;

    /**
     * Abre a conexão e aplica os PRAGMAs obrigatórios (spec 5.1).
     *
     * @param string $caminhoArquivo Caminho absoluto do arquivo .sqlite.
     */
    public function __construct(string $caminhoArquivo)
    {
        $this->pdo = new PDO('sqlite:' . $caminhoArquivo, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        $this->pdo->exec('PRAGMA foreign_keys = ON');
        $this->pdo->exec('PRAGMA journal_mode = WAL');
        $this->pdo->exec('PRAGMA busy_timeout = 5000');
    }

    /**
     * Objeto PDO usado pelos repositórios.
     *
     * @return PDO
     */
    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /**
     * Executa uma operação dentro de uma transação BEGIN IMMEDIATE.
     *
     * O modo IMMEDIATE reserva a escrita logo no início, evitando que duas
     * requisições simultâneas gerem o mesmo número de foto. Chamadas
     * aninhadas reaproveitam a transação externa.
     *
     * @template T
     * @param callable(): T $operacao Código a executar.
     * @return T Retorno da operação.
     * @throws Throwable Repassa qualquer erro após desfazer a transação.
     */
    public function transacao(callable $operacao): mixed
    {
        if ($this->emTransacao) {
            return $operacao();
        }

        $this->pdo->exec('BEGIN IMMEDIATE');
        $this->emTransacao = true;

        try {
            $resultado = $operacao();
            $this->pdo->exec('COMMIT');
            return $resultado;
        } catch (Throwable $erro) {
            $this->pdo->exec('ROLLBACK');
            throw $erro;
        } finally {
            $this->emTransacao = false;
        }
    }
}
