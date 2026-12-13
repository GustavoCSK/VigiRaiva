<?php
declare(strict_types=1);
namespace VigiRaiva\Services;

use PDO;
use VigiRaiva\Support\ApiError;

final class AnimalService
{
    public function __construct(private PDO $db, private StaffService $staff)
    {
    }

    public function list(array $query): array
    {
        $page = max(1, (int) ($query['pagina'] ?? 1));
        $limit = min(100, max(1, (int) ($query['limite'] ?? 20)));
        $stmt = $this->db->prepare('SELECT a.*, (SELECT COUNT(*) FROM ocorrencias o WHERE o.animal_id=a.id) ocorrencias FROM animais a WHERE a.mesclado_em IS NULL ORDER BY a.id DESC LIMIT ? OFFSET ?');
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->bindValue(2, ($page - 1) * $limit, PDO::PARAM_INT);
        $stmt->execute();
        return ['items' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'pagina' => $page, 'limite' => $limit, 'total' => (int) $this->db->query('SELECT COUNT(*) FROM animais WHERE mesclado_em IS NULL')->fetchColumn()];
    }

    public function detail(int $id): array
    {
        $stmt = $this->db->prepare('SELECT * FROM animais WHERE id=?');
        $stmt->execute([$id]);
        $animal = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$animal) {
            throw new ApiError(404, 'NOT_FOUND', 'Animal não encontrado');
        }
        $stmt = $this->db->prepare('SELECT id,protocolo,tipo,enviada_em FROM ocorrencias WHERE animal_id=? ORDER BY id DESC');
        $stmt->execute([$id]);
        $ocorrencias = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt = $this->db->prepare('
            SELECT m.id, m.nome, m.situacao, mm.data_entrada
            FROM matilha_membros mm
            JOIN matilhas m ON m.id=mm.matilha_id
            WHERE mm.animal_id=? AND mm.data_saida IS NULL
            ORDER BY m.nome
        ');
        $stmt->execute([$id]);
        return [
            'animal' => $animal,
            'ocorrencias' => $ocorrencias,
            'matilha' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        ];
    }

    public function photos(int $animalId, array $query): array
    {
        $page = $this->galleryNumber($query['pagina'] ?? '1', 'pagina', 1000000);
        $limit = $this->galleryNumber($query['limite'] ?? '20', 'limite', 100);
        $exists = $this->db->prepare('SELECT 1 FROM animais WHERE id=?');
        $exists->execute([$animalId]);
        if (!$exists->fetchColumn()) {
            throw new ApiError(404, 'NOT_FOUND', 'Animal não encontrado');
        }

        $from = ' FROM fotos f JOIN ocorrencias o ON o.id=f.ocorrencia_id WHERE o.animal_id=:animal_id';
        $count = $this->db->prepare('SELECT COUNT(*)' . $from);
        $count->execute([':animal_id' => $animalId]);
        $total = (int) $count->fetchColumn();

        $stmt = $this->db->prepare(
            'SELECT f.id foto_id, f.sequencia, o.id ocorrencia_id, o.protocolo, o.enviada_em' . $from .
            ' ORDER BY datetime(o.enviada_em) DESC, o.id DESC, f.sequencia ASC, f.id ASC LIMIT :limite OFFSET :offset'
        );
        $stmt->bindValue(':animal_id', $animalId, PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $limit, PDO::PARAM_INT);
        $stmt->execute();
        $items = array_map(static fn(array $row): array => [
            'foto_id' => (int) $row['foto_id'],
            'url' => '/api/imagens/' . $row['foto_id'],
            'ocorrencia_id' => (int) $row['ocorrencia_id'],
            'protocolo' => $row['protocolo'],
            'enviada_em' => (new \DateTimeImmutable($row['enviada_em'], new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('-03:00'))->format('Y-m-d\TH:i:sP'),
            'sequencia' => (int) $row['sequencia'],
        ], $stmt->fetchAll(PDO::FETCH_ASSOC));
        return ['items' => $items, 'pagina' => $page, 'limite' => $limit, 'total' => $total];
    }

    private function galleryNumber(mixed $value, string $field, int $maximum): int
    {
        if (!is_string($value) && !is_int($value)) {
            throw new ApiError(422, 'INVALID_FILTER', "$field inválido");
        }
        $text = (string) $value;
        if (!preg_match('/^[1-9][0-9]*$/D', $text) || strlen($text) > 7 || (int) $text > $maximum) {
            throw new ApiError(422, 'INVALID_FILTER', "$field inválido");
        }
        return (int) $text;
    }

    public function matilha(int $animalId): array
    {
        $this->detail($animalId);
        $stmt = $this->db->prepare('
            SELECT m.id, m.nome, m.situacao, mm.data_entrada
            FROM matilha_membros mm
            JOIN matilhas m ON m.id=mm.matilha_id
            WHERE mm.animal_id=? AND mm.data_saida IS NULL
            ORDER BY m.nome
        ');
        $stmt->execute([$animalId]);
        return ['animal_id' => $animalId, 'matilhas' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    }

    public function matilhaUpdate(int $animalId, array $input, int $user): array
    {
        $current = $this->detail($animalId)['animal'];
        $version = (int) ($input['versao'] ?? 0);
        if ($version !== (int) $current['versao']) {
            throw new ApiError(409, 'VERSION_CONFLICT', 'Registro alterado por outra pessoa');
        }
        $add = array_values(array_unique(array_map('intval', $input['adicionar'] ?? [])));
        $remove = array_values(array_unique(array_map('intval', $input['remover'] ?? [])));
        if (!$add && !$remove) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Informe matilhas para adicionar ou remover');
        }
        $stamp = \VigiRaiva\Support\Clock::now();
        $before = [];
        $after = [];
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            foreach ($add as $matilhaId) {
                $exists = $this->db->prepare('SELECT 1 FROM matilhas WHERE id=? AND situacao=\'ativa\'');
                $exists->execute([$matilhaId]);
                if (!$exists->fetchColumn()) {
                    throw new ApiError(422, 'VALIDATION_ERROR', 'Matilha inexistente ou inativa', ['adicionar' => 'Matilha inválida']);
                }
                $already = $this->db->prepare('SELECT data_saida FROM matilha_membros WHERE matilha_id=? AND animal_id=?');
                $already->execute([$matilhaId, $animalId]);
                $membership = $already->fetch(PDO::FETCH_ASSOC);
                if ($membership && $membership['data_saida'] === null) {
                    throw new ApiError(422, 'VALIDATION_ERROR', 'Animal já pertence a esta matilha', ['adicionar' => 'Já é membro']);
                }
                if ($membership) {
                    $this->db->prepare('UPDATE matilha_membros SET data_saida=NULL WHERE matilha_id=? AND animal_id=?')->execute([$matilhaId, $animalId]);
                } else {
                    $this->db->prepare('INSERT INTO matilha_membros (matilha_id, animal_id, data_entrada) VALUES (?,?,?)')->execute([$matilhaId, $animalId, $stamp]);
                }
                $after[] = $matilhaId;
            }
            foreach ($remove as $matilhaId) {
                $membership = $this->db->prepare('SELECT 1 FROM matilha_membros WHERE matilha_id=? AND animal_id=? AND data_saida IS NULL');
                $membership->execute([$matilhaId, $animalId]);
                if (!$membership->fetchColumn()) {
                    throw new ApiError(422, 'VALIDATION_ERROR', 'Animal não é membro desta matilha', ['remover' => 'Não é membro']);
                }
                $this->db->prepare('UPDATE matilha_membros SET data_saida=? WHERE matilha_id=? AND animal_id=? AND data_saida IS NULL')->execute([$stamp, $matilhaId, $animalId]);
                $before[] = $matilhaId;
            }
            $update = $this->db->prepare('UPDATE animais SET versao=versao+1 WHERE id=? AND versao=? AND mesclado_em IS NULL');
            $update->execute([$animalId, $version]);
            if ($update->rowCount() !== 1) {
                throw new ApiError(409, 'VERSION_CONFLICT', 'Registro alterado por outra pessoa');
            }
            $this->staff->audit($user, 'matilha', 'animal', $animalId, ['antes' => $before, 'depois' => $add, 'removidas' => $remove]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return ['animal_id' => $animalId, 'adicionadas' => $add, 'removidas' => $remove, 'matilhas' => $this->matilha($animalId)['matilhas']];
    }

    public function patch(int $id, array $input, int $user): array
    {
        $current = $this->detail($id)['animal'];
        $version = (int) ($input['versao'] ?? 0);
        if ($version !== (int) $current['versao']) {
            throw new ApiError(409, 'VERSION_CONFLICT', 'Registro alterado por outra pessoa');
        }
        $values = [];
        foreach (['houve_ataque', 'vacinado'] as $key) {
            $value = array_key_exists($key, $input) ? $input[$key] : $current[$key];
            if ($value !== null && !in_array($value, [0, 1, '0', '1'], true)) {
                throw new ApiError(422, 'VALIDATION_ERROR', 'Valor inválido', [$key => 'Use sim, não ou desconhecido']);
            }
            $values[$key] = $value === null ? null : (int) $value;
        }
        $values['castrado'] = array_key_exists('castrado', $input) ? $input['castrado'] : $current['castrado'];
        if ($values['castrado'] !== null && !in_array($values['castrado'], ['sim', 'nao', 'em_andamento'], true)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Castração inválida');
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE animais SET houve_ataque=?,vacinado=?,castrado=?,versao=versao+1 WHERE id=? AND versao=? AND mesclado_em IS NULL');
            $stmt->execute([$values['houve_ataque'], $values['vacinado'], $values['castrado'], $id, $version]);
            if ($stmt->rowCount() !== 1) {
                throw new ApiError(409, 'VERSION_CONFLICT', 'Registro alterado por outra pessoa');
            }
            $this->staff->audit($user, 'complementar', 'animal', $id, ['antes' => $current, 'depois' => $values]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        $count = $this->db->prepare("SELECT COUNT(*) FROM ocorrencias WHERE animal_id=? AND categoria='ataque'");
        $count->execute([$id]);
        return ['animal' => $this->detail($id)['animal'], 'divergencia_ataque' => $values['houve_ataque'] === 0 && (int) $count->fetchColumn() > 0];
    }

    public function merge(array $input, int $user): array
    {
        $keep = (int) ($input['manter_id'] ?? 0);
        $sources = array_values(array_unique(array_map('intval', $input['mesclar_ids'] ?? [])));
        if ($keep < 1 || !$sources || in_array($keep, $sources, true)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Selecione cadastros distintos');
        }
        $all = array_merge([$keep], $sources);
        $versions = $input['versoes'] ?? [];
        $resolution = $input['resolucao'] ?? [];
        foreach (['houve_ataque', 'vacinado', 'castrado'] as $field) {
            if (!array_key_exists($field, $resolution)) {
                throw new ApiError(422, 'VALIDATION_ERROR', 'Resolva os campos do animal', [$field => 'Obrigatório']);
            }
        }
        if (!in_array($resolution['houve_ataque'], [null, 0, 1], true) || !in_array($resolution['vacinado'], [null, 0, 1], true) || !in_array($resolution['castrado'], [null, 'sim', 'nao', 'em_andamento'], true)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Resolução inválida');
        }
        $before = [];
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            foreach ($all as $id) {
                $animal = $this->detail($id)['animal'];
                if ($animal['mesclado_em'] !== null || (int) ($versions[(string) $id] ?? 0) !== (int) $animal['versao']) {
                    throw new ApiError(409, 'VERSION_CONFLICT', 'Cadastro alterado ou já unificado');
                }
            }
            foreach ($sources as $source) {
                $stmt = $this->db->prepare('SELECT id,animal_id FROM ocorrencias WHERE animal_id=?');
                $stmt->execute([$source]);
                $before = array_merge($before, $stmt->fetchAll(PDO::FETCH_ASSOC));
                $this->db->prepare('UPDATE ocorrencias SET animal_id=?,versao=versao+1 WHERE animal_id=?')->execute([$keep, $source]);
                $this->db->prepare("UPDATE animais SET mesclado_em=?,situacao='mesclado',versao=versao+1 WHERE id=?")->execute([$keep, $source]);
            }
            $this->db->prepare("UPDATE animais SET situacao='consolidado',houve_ataque=?,vacinado=?,castrado=?,versao=versao+1 WHERE id=?")->execute([$resolution['houve_ataque'], $resolution['vacinado'], $resolution['castrado'], $keep]);
            $details = ['fontes' => $sources, 'vinculos_anteriores' => $before, 'resolucao' => $resolution];
            $this->db->prepare('INSERT INTO unificacoes (manter_id,autor_id,data,detalhes) VALUES (?,?,?,?)')->execute([$keep, $user, \VigiRaiva\Support\Clock::now(), json_encode($details, JSON_THROW_ON_ERROR)]);
            $mergeId = (int) $this->db->lastInsertId();
            $this->staff->audit($user, 'unificar', 'animal', $keep, $details);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return ['animal' => $this->detail($keep)['animal'], 'unificacao_id' => $mergeId];
    }

    public function correct(int $mergeId, array $input, int $user): array
    {
        $target = (int) ($input['animal_destino_id'] ?? 0);
        $ids = array_values(array_unique(array_map('intval', $input['ocorrencia_ids'] ?? [])));
        $reason = trim((string) ($input['motivo'] ?? ''));
        if (!$ids || $reason === '') {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Informe ocorrências e motivo');
        }
        $targetAnimal = $this->detail($target)['animal'];
        if ((int) ($input['versao'] ?? 0) !== (int) $targetAnimal['versao']) {
            throw new ApiError(409, 'VERSION_CONFLICT', 'Cadastro alterado por outra pessoa');
        }
        $stmt = $this->db->prepare('SELECT manter_id,detalhes FROM unificacoes WHERE id=?');
        $stmt->execute([$mergeId]);
        $merge = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$merge) {
            throw new ApiError(404, 'NOT_FOUND', 'Unificação não encontrada');
        }
        $sources = json_decode($merge['detalhes'], true)['fontes'] ?? [];
        $originalLinks = json_decode($merge['detalhes'], true)['vinculos_anteriores'] ?? [];
        $eligibleIds = array_map('intval', array_column($originalLinks, 'id'));
        if (array_diff($ids, $eligibleIds)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Ocorrência não pertence à unificação');
        }
        if ($targetAnimal['mesclado_em'] !== null && ((int) $targetAnimal['mesclado_em'] !== (int) $merge['manter_id'] || !in_array($target, $sources, true))) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Destino não pertence a esta unificação');
        }
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $targetAnimal = $this->detail($target)['animal'];
            if ((int) $targetAnimal['versao'] !== (int) $input['versao']) {
                throw new ApiError(409, 'VERSION_CONFLICT', 'Cadastro alterado por outra pessoa');
            }
            if ($targetAnimal['mesclado_em'] !== null) {
                $this->db->prepare("UPDATE animais SET mesclado_em=NULL,situacao='provisorio',versao=versao+1 WHERE id=?")->execute([$target]);
            }
            $before = [];
            foreach ($ids as $id) {
                $stmt = $this->db->prepare('SELECT animal_id FROM ocorrencias WHERE id=?');
                $stmt->execute([$id]);
                $old = $stmt->fetchColumn();
                if ($old === false) {
                    throw new ApiError(404, 'NOT_FOUND', 'Ocorrência não encontrada');
                }
                if ((int) $old !== (int) $merge['manter_id']) {
                    throw new ApiError(409, 'VERSION_CONFLICT', 'Vínculo da ocorrência mudou desde a unificação');
                }
                $before[$id] = (int) $old;
                $this->db->prepare('UPDATE ocorrencias SET animal_id=?,versao=versao+1 WHERE id=?')->execute([$target, $id]);
            }
            $this->staff->audit($user, 'corrigir_unificacao', 'unificacao', $mergeId, ['antes' => $before, 'destino' => $target, 'motivo' => $reason]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return ['ocorrencia_ids' => $ids, 'animal_destino_id' => $target];
    }
}
