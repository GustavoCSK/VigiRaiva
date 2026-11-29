<?php
declare(strict_types=1);
namespace VigiRaiva\Services;

use PDO;
use VigiRaiva\Support\ApiError;

final class StaffService
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array{sql:string,params:array} */
    public function filters(array $query): array
    {
        $conditions = [];
        $params = [];
        $equals = ['tipo' => 'o.tipo', 'categoria' => 'o.categoria', 'contato' => 'o.contato', 'protocolo' => 'o.protocolo', 'andamento' => 'o.andamento', 'porte' => 'o.porte', 'agressivo' => 'o.agressivo', 'saude' => 'o.saude', 'em_grupo' => 'o.em_grupo', 'animal' => 'a.codigo', 'vacinado' => 'a.vacinado', 'castrado' => 'a.castrado', 'houve_ataque' => 'a.houve_ataque', 'bairro' => 'o.bairro_id', 'bairro_estado' => 'o.bairro_estado'];
        foreach ($equals as $key => $column) {
            if (!isset($query[$key]) || $query[$key] === '') {
                continue;
            }
            if (in_array($key, ['vacinado', 'castrado', 'houve_ataque'], true) && $query[$key] === 'nao_informado') {
                $conditions[] = "$column IS NULL";
                continue;
            }
            if ($key === 'bairro' && $query[$key] === 'sem_bairro') {
                $conditions[] = 'o.bairro_id IS NULL';
                continue;
            }
            $conditions[] = "$column = ?";
            $params[] = $query[$key];
        }
        if (isset($query['lida']) && $query['lida'] !== '') {
            $conditions[] = 'o.primeira_leitura_em IS ' . ((string) $query['lida'] === '1' ? 'NOT NULL' : 'NULL');
        }
        if (isset($query['foto']) && $query['foto'] !== '') {
            $conditions[] = ((string) $query['foto'] === '1' ? 'EXISTS' : 'NOT EXISTS') . ' (SELECT 1 FROM fotos f WHERE f.ocorrencia_id=o.id)';
        }
        if (!empty($query['lesao'])) {
            $conditions[] = 'EXISTS (SELECT 1 FROM lesoes l WHERE l.ocorrencia_id=o.id AND l.lesao=?)';
            $params[] = $query['lesao'];
        }
        $zone = new \DateTimeZone('America/Sao_Paulo');
        foreach (['inicio' => '>=', 'fim' => '<'] as $key => $operator) {
            if (empty($query[$key])) {
                continue;
            }
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $query[$key], $zone);
            if (!$date || $date->format('Y-m-d') !== $query[$key]) {
                throw new ApiError(422, 'VALIDATION_ERROR', 'Data inválida', [$key => 'Use AAAA-MM-DD']);
            }
            if ($key === 'fim') {
                $date = $date->modify('+1 day');
            }
            $conditions[] = "o.enviada_em $operator ?";
            $params[] = $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
        }
        return ['sql' => $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '', 'params' => $params];
    }

    public function list(array $query): array
    {
        $page = max(1, (int) ($query['pagina'] ?? 1));
        $limit = min(100, max(1, (int) ($query['limite'] ?? 20)));
        $filter = $this->filters($query);
        $from = ' FROM ocorrencias o JOIN animais a ON a.id=o.animal_id';
        $count = $this->db->prepare('SELECT COUNT(*)' . $from . $filter['sql']);
        $count->execute($filter['params']);
        $sql = 'SELECT o.id,o.protocolo,o.tipo,o.categoria,o.contato,o.enviada_em,o.latitude,o.longitude,o.bairro_id,o.bairro_estado,o.andamento,o.versao,a.codigo animal_codigo,(o.primeira_leitura_em IS NOT NULL) lida,(SELECT id FROM fotos f WHERE f.ocorrencia_id=o.id ORDER BY sequencia LIMIT 1) foto_id' . $from . $filter['sql'] . ' ORDER BY o.id DESC LIMIT ? OFFSET ?';
        $stmt = $this->db->prepare($sql);
        $params = array_merge($filter['params'], [$limit, ($page - 1) * $limit]);
        foreach ($params as $index => $value) {
            $stmt->bindValue($index + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($items as &$item) {
            $item['id'] = (int) $item['id'];
            $item['lida'] = (bool) $item['lida'];
            $item['versao'] = (int) $item['versao'];
            $item['foto_principal_url'] = $item['foto_id'] ? '/api/imagens/' . $item['foto_id'] : null;
            unset($item['foto_id']);
        }
        return ['items' => $items, 'pagina' => $page, 'limite' => $limit, 'total' => (int) $count->fetchColumn()];
    }

    public function detail(int $id, bool $personal = false): array
    {
        $stmt = $this->db->prepare('SELECT o.*,a.codigo animal_codigo FROM ocorrencias o JOIN animais a ON a.id=o.animal_id WHERE o.id=?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new ApiError(404, 'NOT_FOUND', 'Ocorrência não encontrada');
        }
        foreach (['id', 'animal_id', 'versao'] as $key) {
            $row[$key] = (int) $row[$key];
        }
        $row['lida'] = $row['primeira_leitura_em'] !== null;
        if (!$personal || $row['categoria'] === 'avistamento') {
            unset($row['nome'], $row['telefone'], $row['cpf']);
        }
        $stmt = $this->db->prepare('SELECT id,sequencia FROM fotos WHERE ocorrencia_id=? ORDER BY sequencia');
        $stmt->execute([$id]);
        $row['fotos'] = array_map(static fn($photo) => ['id' => (int) $photo['id'], 'sequencia' => (int) $photo['sequencia'], 'url' => '/api/imagens/' . $photo['id']], $stmt->fetchAll(PDO::FETCH_ASSOC));
        $stmt = $this->db->prepare('SELECT lesao FROM lesoes WHERE ocorrencia_id=? ORDER BY lesao');
        $stmt->execute([$id]);
        $row['lesoes'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $stmt = $this->db->prepare('SELECT id,ocorrencia_id,autor_id,data,anterior andamento_anterior,novo andamento_novo,descricao FROM andamentos WHERE ocorrencia_id=? ORDER BY id');
        $stmt->execute([$id]);
        return ['ocorrencia' => $row, 'historico_andamentos' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    }

    public function read(int $id, int $user): array
    {
        $stamp = gmdate('Y-m-d\TH:i:s\Z');
        $stmt = $this->db->prepare('UPDATE ocorrencias SET primeira_leitura_em=?,primeira_leitura_por=? WHERE id=? AND primeira_leitura_em IS NULL');
        $stmt->execute([$stamp, $user, $id]);
        $stmt = $this->db->prepare('SELECT primeira_leitura_em,primeira_leitura_por FROM ocorrencias WHERE id=?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new ApiError(404, 'NOT_FOUND', 'Ocorrência não encontrada');
        }
        return ['lida' => true, 'primeira_leitura_em' => $row['primeira_leitura_em'], 'primeira_leitura_por' => (int) $row['primeira_leitura_por']];
    }

    public function patch(int $id, array $input, int $user, bool $personal = false): array
    {
        $current = $this->detail($id)['ocorrencia'];
        $version = (int) ($input['versao'] ?? 0);
        if ($version !== $current['versao']) {
            throw new ApiError(409, 'VERSION_CONFLICT', 'Registro alterado por outra pessoa');
        }
        $category = $input['categoria'] ?? $current['categoria'];
        $contact = $input['contato'] ?? $current['contato'];
        $lesions = $input['lesoes'] ?? $current['lesoes'];
        if (!in_array($category, ['avistamento', 'ataque'], true) || !is_array($lesions)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Classificação inválida');
        }
        if ($category === 'avistamento') {
            $contact = null;
            $lesions = [];
        }
        if ($category === 'ataque' && !in_array($contact, ['mordedura', 'arranhao', 'lambedura'], true)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Contato inválido');
        }
        if (array_diff($lesions, ['profundo', 'corte', 'lacerado', 'arranhao', 'lambedura', 'perfurante'])) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Lesão inválida');
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE ocorrencias SET categoria=?,contato=?,versao=versao+1 WHERE id=? AND versao=?');
            $stmt->execute([$category, $contact, $id, $version]);
            if ($stmt->rowCount() !== 1) {
                throw new ApiError(409, 'VERSION_CONFLICT', 'Registro alterado por outra pessoa');
            }
            $this->db->prepare('DELETE FROM lesoes WHERE ocorrencia_id=?')->execute([$id]);
            foreach (array_unique($lesions) as $lesion) {
                $this->db->prepare('INSERT INTO lesoes VALUES (?,?)')->execute([$id, $lesion]);
            }
            $this->audit($user, 'complementar', 'ocorrencia', $id, ['antes' => [$current['categoria'], $current['contato'], $current['lesoes']], 'depois' => [$category, $contact, $lesions]]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return $this->detail($id, $personal);
    }

    public function progress(int $id, array $input, int $user, bool $personal = false): array
    {
        $current = $this->detail($id)['ocorrencia'];
        $version = (int) ($input['versao'] ?? 0);
        $next = $input['andamento'] ?? null;
        if (!in_array($next, ['pendente', 'concluido'], true)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Andamento inválido');
        }
        if ($version !== $current['versao']) {
            throw new ApiError(409, 'VERSION_CONFLICT', 'Registro alterado por outra pessoa');
        }
        $description = trim((string) ($input['descricao'] ?? ''));
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE ocorrencias SET andamento=?,descricao_andamento=?,versao=versao+1 WHERE id=? AND versao=?');
            $stmt->execute([$next, $description === '' ? null : $description, $id, $version]);
            if ($stmt->rowCount() !== 1) {
                throw new ApiError(409, 'VERSION_CONFLICT', 'Registro alterado por outra pessoa');
            }
            $this->db->prepare('INSERT INTO andamentos (ocorrencia_id,autor_id,data,anterior,novo,descricao) VALUES (?,?,?,?,?,?)')->execute([$id, $user, gmdate('Y-m-d\TH:i:s\Z'), $current['andamento'], $next, $description === '' ? null : $description]);
            $this->audit($user, 'andamento', 'ocorrencia', $id, ['anterior' => $current['andamento'], 'novo' => $next]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return $this->detail($id, $personal);
    }

    public function audit(int $user, string $action, string $entity, int $id, array $details): void
    {
        $this->db->prepare('INSERT INTO auditoria (autor_id,acao,entidade,entidade_id,data,detalhes) VALUES (?,?,?,?,?,?)')->execute([$user, $action, $entity, $id, gmdate('Y-m-d\TH:i:s\Z'), json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    }
}
