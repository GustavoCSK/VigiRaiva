<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\DataHora;
use PDO;

/**
 * Acesso à tabela historico_status (auditoria da RN01).
 */
final class HistoricoStatusRepository
{
    /**
     * @param PDO $pdo
     */
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param int         $registroId
     * @param int|null    $statusAnteriorId null na criação do registro.
     * @param int         $statusNovoId
     * @param int|null    $usuarioId        null em registros públicos.
     * @param string|null $observacao
     */
    public function inserir(int $registroId, ?int $statusAnteriorId, int $statusNovoId, ?int $usuarioId, ?string $observacao): void
    {
        $consulta = $this->pdo->prepare(
            'INSERT INTO historico_status (registro_id, status_anterior_id, status_novo_id, usuario_id, observacao, criado_em)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $consulta->execute([$registroId, $statusAnteriorId, $statusNovoId, $usuarioId, $observacao, DataHora::agora()]);
    }

    /**
     * @param int $registroId
     * @return list<array<string, mixed>> Do mais antigo para o mais recente.
     */
    public function listarPorRegistro(int $registroId): array
    {
        $consulta = $this->pdo->prepare(
            'SELECT h.id, h.criado_em, h.observacao,
                    sa.nome AS status_anterior_nome, sn.nome AS status_novo_nome, sn.cor AS status_novo_cor,
                    u.nome AS usuario_nome
             FROM historico_status h
             LEFT JOIN status sa ON sa.id = h.status_anterior_id
             JOIN status sn ON sn.id = h.status_novo_id
             LEFT JOIN usuario u ON u.id = h.usuario_id
             WHERE h.registro_id = ?
             ORDER BY h.criado_em, h.id'
        );
        $consulta->execute([$registroId]);

        return $consulta->fetchAll();
    }
}
