<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\DataHora;
use App\Models\Matilha;
use PDO;

/**
 * Acesso à tabela matilha.
 */
final class MatilhaRepository
{
    /**
     * @param PDO $pdo
     */
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return list<array<string, mixed>> Com quantidade de animais.
     */
    public function listar(): array
    {
        return $this->pdo->query(
            'SELECT m.*, (SELECT COUNT(*) FROM animal a WHERE a.matilha_id = m.id) AS quantidade_animais
             FROM matilha m ORDER BY m.nome'
        )->fetchAll();
    }

    /**
     * @param int $id
     * @return Matilha|null
     */
    public function buscarPorId(int $id): ?Matilha
    {
        $consulta = $this->pdo->prepare('SELECT * FROM matilha WHERE id = ?');
        $consulta->execute([$id]);
        $linha = $consulta->fetch();

        return $linha ? Matilha::deLinha($linha) : null;
    }

    /**
     * @param string      $nome
     * @param string|null $observacoes
     * @param int         $criadoPorId
     * @return int Id criado.
     */
    public function inserir(string $nome, ?string $observacoes, int $criadoPorId): int
    {
        $agora = DataHora::agora();
        $consulta = $this->pdo->prepare(
            'INSERT INTO matilha (nome, observacoes, criado_por_id, criado_em, atualizado_em) VALUES (?, ?, ?, ?, ?)'
        );
        $consulta->execute([$nome, $observacoes, $criadoPorId, $agora, $agora]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param int         $id
     * @param string      $nome
     * @param string|null $observacoes
     */
    public function atualizar(int $id, string $nome, ?string $observacoes): void
    {
        $consulta = $this->pdo->prepare('UPDATE matilha SET nome = ?, observacoes = ?, atualizado_em = ? WHERE id = ?');
        $consulta->execute([$nome, $observacoes, DataHora::agora(), $id]);
    }

    /**
     * Animais ficam sem matilha (ON DELETE SET NULL).
     *
     * @param int $id
     */
    public function excluir(int $id): void
    {
        $this->pdo->prepare('DELETE FROM matilha WHERE id = ?')->execute([$id]);
    }
}
