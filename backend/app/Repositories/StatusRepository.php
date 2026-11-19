<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\DataHora;
use App\Enums\StatusSistema;
use App\Models\Status;
use PDO;

/**
 * Acesso à tabela status.
 */
final class StatusRepository
{
    /**
     * @param PDO $pdo
     */
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param bool $apenasAtivos
     * @return list<Status> Ordenados por "ordem" e nome.
     */
    public function listar(bool $apenasAtivos = false): array
    {
        $sql = 'SELECT * FROM status' . ($apenasAtivos ? ' WHERE ativo = 1' : '') . ' ORDER BY ordem, nome';
        $linhas = $this->pdo->query($sql)->fetchAll();

        return array_map(static fn (array $linha): Status => Status::deLinha($linha), $linhas);
    }

    /**
     * @param int $id
     * @return Status|null
     */
    public function buscarPorId(int $id): ?Status
    {
        $consulta = $this->pdo->prepare('SELECT * FROM status WHERE id = ?');
        $consulta->execute([$id]);
        $linha = $consulta->fetch();

        return $linha ? Status::deLinha($linha) : null;
    }

    /**
     * @param StatusSistema $chave
     * @return Status
     * @throws \RuntimeException Se a migration de status não foi aplicada.
     */
    public function buscarPorChave(StatusSistema $chave): Status
    {
        $consulta = $this->pdo->prepare('SELECT * FROM status WHERE chave_sistema = ?');
        $consulta->execute([$chave->value]);
        $linha = $consulta->fetch();

        if (!$linha) {
            throw new \RuntimeException("Status de sistema ausente: {$chave->value}. Rode as migrations.");
        }

        return Status::deLinha($linha);
    }

    /**
     * @param array{nome: string, descricao: ?string, cor: string, contabiliza_estatistica: bool, ordem: int, ativo: bool} $dados
     * @return int Id criado.
     */
    public function inserir(array $dados): int
    {
        $agora = DataHora::agora();
        $consulta = $this->pdo->prepare(
            'INSERT INTO status (nome, descricao, cor, contabiliza_estatistica, ordem, ativo, criado_em, atualizado_em)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $consulta->execute([
            $dados['nome'], $dados['descricao'], $dados['cor'], (int) $dados['contabiliza_estatistica'],
            $dados['ordem'], (int) $dados['ativo'], $agora, $agora,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param int $id
     * @param array{nome: string, descricao: ?string, cor: string, contabiliza_estatistica: bool, ordem: int, ativo: bool} $dados
     */
    public function atualizar(int $id, array $dados): void
    {
        $consulta = $this->pdo->prepare(
            'UPDATE status SET nome = ?, descricao = ?, cor = ?, contabiliza_estatistica = ?, ordem = ?, ativo = ?, atualizado_em = ?
             WHERE id = ?'
        );
        $consulta->execute([
            $dados['nome'], $dados['descricao'], $dados['cor'], (int) $dados['contabiliza_estatistica'],
            $dados['ordem'], (int) $dados['ativo'], DataHora::agora(), $id,
        ]);
    }

    /**
     * @param int $id
     */
    public function excluir(int $id): void
    {
        $this->pdo->prepare('DELETE FROM status WHERE id = ?')->execute([$id]);
    }

    /**
     * Status está em uso se algum registro ou histórico o referencia.
     *
     * @param int $id
     * @return bool
     */
    public function estaEmUso(int $id): bool
    {
        $consulta = $this->pdo->prepare(
            'SELECT EXISTS (SELECT 1 FROM registro WHERE status_id = ?)
                 OR EXISTS (SELECT 1 FROM historico_status WHERE status_novo_id = ? OR status_anterior_id = ?)'
        );
        $consulta->execute([$id, $id, $id]);

        return (bool) $consulta->fetchColumn();
    }

    /**
     * @param string   $nome
     * @param int|null $ignorarId
     * @return bool
     */
    public function nomeEmUso(string $nome, ?int $ignorarId = null): bool
    {
        $consulta = $this->pdo->prepare('SELECT 1 FROM status WHERE lower(nome) = lower(?) AND id != ?');
        $consulta->execute([$nome, $ignorarId ?? 0]);

        return (bool) $consulta->fetchColumn();
    }
}
