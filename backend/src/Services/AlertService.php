<?php
declare(strict_types=1);
namespace VigiRaiva\Services;

use PDO;
use VigiRaiva\Support\ApiError;

final class AlertService
{
    public function __construct(private PDO $db)
    {
    }

    /** Creates one event and a separate receipt for every active staff recipient. */
    public function ensureForOccurrence(int $occurrenceId): void
    {
        $stmt = $this->db->prepare('SELECT tipo,agressivo,categoria FROM ocorrencias WHERE id=?');
        $stmt->execute([$occurrenceId]);
        $occurrence = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$occurrence || ($occurrence['tipo'] !== 'mordedura' && !(int) $occurrence['agressivo'] && $occurrence['categoria'] !== 'ataque')) {
            return;
        }
        $this->db->prepare('INSERT OR IGNORE INTO alertas (ocorrencia_id,criado_em) VALUES (?,?)')
            ->execute([$occurrenceId, \VigiRaiva\Support\Clock::now()]);
        $stmt = $this->db->prepare('SELECT id FROM alertas WHERE ocorrencia_id=?');
        $stmt->execute([$occurrenceId]);
        $alertId = (int) $stmt->fetchColumn();
        $users = $this->db->query("SELECT id FROM usuarios WHERE ativo=1 AND (perfil IN ('agente','gestor','administrador') OR perfil IS NULL)")->fetchAll(PDO::FETCH_COLUMN);
        $recipient = $this->db->prepare('INSERT OR IGNORE INTO alerta_destinatarios (alerta_id,usuario_id,lido_em) VALUES (?,?,NULL)');
        foreach ($users as $userId) {
            $recipient->execute([$alertId, $userId]);
        }
    }

    public function list(int $user, array $query): array
    {
        $situation = (string) ($query['situacao'] ?? 'todos');
        if (!in_array($situation, ['todos', 'lidos', 'nao_lidos'], true)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Filtro de alertas inválido');
        }
        $page = max(1, (int) ($query['pagina'] ?? 1));
        $limit = min(100, max(1, (int) ($query['limite'] ?? 20)));
        $condition = match ($situation) {
            'lidos' => ' AND d.lido_em IS NOT NULL',
            'nao_lidos' => ' AND d.lido_em IS NULL',
            default => '',
        };
        $from = ' FROM alerta_destinatarios d JOIN alertas a ON a.id=d.alerta_id JOIN ocorrencias o ON o.id=a.ocorrencia_id WHERE d.usuario_id=?' . $condition;
        $count = $this->db->prepare('SELECT COUNT(*)' . $from);
        $count->execute([$user]);
        $stmt = $this->db->prepare('SELECT a.id,a.ocorrencia_id,o.protocolo,a.criado_em,d.lido_em' . $from . ' ORDER BY a.id DESC LIMIT ? OFFSET ?');
        $stmt->bindValue(1, $user, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->bindValue(3, ($page - 1) * $limit, PDO::PARAM_INT);
        $stmt->execute();
        return [
            'items' => array_map($this->output(...), $stmt->fetchAll(PDO::FETCH_ASSOC)),
            'nao_lidos' => $this->unreadCount($user),
            'total' => (int) $count->fetchColumn(),
            'pagina' => $page,
            'limite' => $limit,
        ];
    }

    public function setRead(int $alertId, int $user, array $input): array
    {
        $read = $this->readFlag($input);
        $this->updateRecipient($alertId, $user, $read);
        return ['alerta' => $this->findForUser($alertId, $user), 'nao_lidos' => $this->unreadCount($user)];
    }

    public function batch(int $user, array $input): array
    {
        $read = $this->readFlag($input);
        $ids = $input['ids'] ?? null;
        if (!is_array($ids) || !array_is_list($ids) || $ids === [] || count($ids) > 100) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Selecione de 1 a 100 alertas', ['ids' => 'Lista inválida']);
        }
        $ids = array_values(array_unique($ids, SORT_REGULAR));
        foreach ($ids as $id) {
            if (!is_int($id) || $id < 1) {
                throw new ApiError(422, 'VALIDATION_ERROR', 'Identificador de alerta inválido', ['ids' => 'Use números inteiros']);
            }
        }
        $this->db->beginTransaction();
        try {
            foreach ($ids as $id) {
                $this->updateRecipient($id, $user, $read);
            }
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return ['items' => array_map(fn(int $id): array => $this->findForUser($id, $user), $ids), 'nao_lidos' => $this->unreadCount($user)];
    }

    private function readFlag(array $input): bool
    {
        if (!array_key_exists('lido', $input) || !is_bool($input['lido'])) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Estado de leitura inválido', ['lido' => 'Use verdadeiro ou falso']);
        }
        return $input['lido'];
    }

    private function updateRecipient(int $alertId, int $user, bool $read): void
    {
        $this->findForUser($alertId, $user);
        if ($read) {
            $stmt = $this->db->prepare('UPDATE alerta_destinatarios SET lido_em=COALESCE(lido_em,?) WHERE alerta_id=? AND usuario_id=?');
            $stmt->execute([\VigiRaiva\Support\Clock::now(), $alertId, $user]);
        } else {
            $this->db->prepare('UPDATE alerta_destinatarios SET lido_em=NULL WHERE alerta_id=? AND usuario_id=?')->execute([$alertId, $user]);
        }
    }

    private function findForUser(int $alertId, int $user): array
    {
        $stmt = $this->db->prepare('SELECT a.id,a.ocorrencia_id,o.protocolo,a.criado_em,d.lido_em FROM alerta_destinatarios d JOIN alertas a ON a.id=d.alerta_id JOIN ocorrencias o ON o.id=a.ocorrencia_id WHERE a.id=? AND d.usuario_id=?');
        $stmt->execute([$alertId, $user]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new ApiError(404, 'NOT_FOUND', 'Alerta não encontrado');
        }
        return $this->output($row);
    }

    private function unreadCount(int $user): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM alerta_destinatarios WHERE usuario_id=? AND lido_em IS NULL');
        $stmt->execute([$user]);
        return (int) $stmt->fetchColumn();
    }

    private function output(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'ocorrencia_id' => (int) $row['ocorrencia_id'],
            'protocolo' => $row['protocolo'],
            'criado_em' => $row['criado_em'],
            'lido_em' => $row['lido_em'],
            'lido' => $row['lido_em'] !== null,
        ];
    }
}
