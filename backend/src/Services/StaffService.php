<?php
declare(strict_types=1);
namespace VigiRaiva\Services;

use PDO;
use VigiRaiva\Services\AlertService;
use VigiRaiva\Support\ApiError;

final class StaffService
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * Condições de igualdade e filtros extras (bairro, categoria, contato, etc.),
     * sem os bounds de período. É o escopo compartilhado reusado por registros,
     * fechamentos e mapa, para que todas as métricas do resumo filtrem pelo
     * mesmo conjunto de ocorrências.
     *
     * @return array{sql:string,params:array}
     */
    public function filterConditions(array $query): array
    {
        $conditions = [];
        $params = [];
        $equals = ['tipo' => 'o.tipo', 'categoria' => 'o.categoria', 'contato' => 'o.contato', 'protocolo' => 'o.protocolo', 'andamento' => 'o.andamento', 'porte' => 'o.porte', 'agressivo' => 'o.agressivo', 'saude' => 'o.saude', 'em_grupo' => 'o.em_grupo', 'animal' => 'a.codigo', 'vacinado' => 'a.vacinado', 'castrado' => 'a.castrado', 'houve_ataque' => 'a.houve_ataque', 'bairro' => 'o.bairro_id', 'bairro_estado' => 'o.bairro_estado', 'status_id' => 'o.status_id'];
        // `status` é aceito como alias de `andamento` no contrato de filtro normalizado (ALT-02/04).
        if (isset($query['status']) && $query['status'] !== '') {
            $query['andamento'] = $query['status'];
        }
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
        return ['sql' => $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '', 'params' => $params];
    }

    /** @return array{sql:string,params:array} */
    public function filters(array $query): array
    {
        $base = $this->filterConditions($query);
        $conditions = [];
        $params = [];
        if ($base['sql'] !== '') {
            $conditions[] = substr($base['sql'], strlen('WHERE '));
            $params = $base['params'];
        }
        $zone = new \DateTimeZone('-03:00');
        $dateBounds = [];
        foreach (['inicio' => '>=', 'fim' => '<'] as $key => $operator) {
            if (empty($query[$key])) {
                continue;
            }
            $date = is_string($query[$key]) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $query[$key], $zone) : false;
            if (!$date || $date->format('Y-m-d') !== $query[$key]) {
                throw new ApiError(422, 'VALIDATION_ERROR', 'Data inválida', [$key => 'Use AAAA-MM-DD']);
            }
            if ($key === 'fim') {
                $date = $date->modify('+1 day');
            }
            $dateBounds[$key] = $date->setTimezone(new \DateTimeZone('UTC'));
            $conditions[] = "datetime(o.enviada_em) $operator datetime(?)";
            $params[] = $dateBounds[$key]->format('Y-m-d\TH:i:s\Z');
        }
        // Reversed-range: início não pode ser posterior ao fim (fuso local).
        if (isset($dateBounds['inicio'], $dateBounds['fim']) && $dateBounds['inicio'] >= $dateBounds['fim']) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Período invertido', ['fim' => 'O fim não pode ser anterior ao início']);
        }
        return ['sql' => $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '', 'params' => $params];
    }

    public function list(array $query): array
    {
        $page = max(1, (int) ($query['pagina'] ?? 1));
        $limit = min(100, max(1, (int) ($query['limite'] ?? 20)));
        $filter = $this->filters($query);
        $from = ' FROM ocorrencias o JOIN animais a ON a.id=o.animal_id LEFT JOIN status s ON s.id=o.status_id';
        $count = $this->db->prepare('SELECT COUNT(*)' . $from . $filter['sql']);
        $count->execute($filter['params']);
        $pending = ($query['status'] ?? $query['andamento'] ?? null) === 'pendente';
        $order = $pending ? 'datetime(o.enviada_em) ASC, o.id ASC' : 'o.id DESC';
        $sql = 'SELECT o.id,o.protocolo,o.tipo,o.categoria,o.contato,o.enviada_em,o.latitude,o.longitude,o.bairro_id,o.bairro_estado,o.andamento,o.versao,o.status_id,s.nome status_nome,s.categoria status_categoria,s.ativo status_ativo,a.codigo animal_codigo,(o.primeira_leitura_em IS NOT NULL) lida,(SELECT id FROM fotos f WHERE f.ocorrencia_id=o.id ORDER BY sequencia LIMIT 1) foto_id' . $from . $filter['sql'] . ' ORDER BY ' . $order . ' LIMIT ? OFFSET ?';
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
            $item['status_id'] = $item['status_id'] === null ? null : (int) $item['status_id'];
            $item['status'] = $item['status_id'] === null ? null : ['id' => $item['status_id'], 'nome' => $item['status_nome'], 'categoria' => $item['status_categoria'], 'ativo' => (bool) $item['status_ativo']];
            unset($item['foto_id'], $item['status_nome'], $item['status_categoria'], $item['status_ativo']);
        }
        return ['items' => $items, 'pagina' => $page, 'limite' => $limit, 'total' => (int) $count->fetchColumn()];
    }

    /** Paginated report preview with only the columns the preview renders. */
    public function reportPreviewList(array $query): array
    {
        $page = max(1, (int) ($query['pagina'] ?? 1));
        $limit = min(100, max(1, (int) ($query['limite'] ?? 20)));
        $filter = $this->filters($query);
        $from = ' FROM ocorrencias o JOIN animais a ON a.id=o.animal_id';
        $count = $this->db->prepare('SELECT COUNT(*)' . $from . $filter['sql']);
        $count->execute($filter['params']);
        $pending = ($query['status'] ?? $query['andamento'] ?? null) === 'pendente';
        $order = $pending ? 'datetime(o.enviada_em) ASC, o.id ASC' : 'o.id DESC';
        $stmt = $this->db->prepare('SELECT o.id,o.protocolo,o.tipo,o.enviada_em,o.bairro_id' . $from . $filter['sql'] . ' ORDER BY ' . $order . ' LIMIT ? OFFSET ?');
        foreach (array_merge($filter['params'], [$limit, ($page - 1) * $limit]) as $index => $value) {
            $stmt->bindValue($index + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($items as &$item) {
            $item['id'] = (int) $item['id'];
        }
        return ['items' => $items, 'pagina' => $page, 'limite' => $limit, 'total' => (int) $count->fetchColumn()];
    }

    /**
     * Cartões da home operacional (ALT-02).
     *
     * Ambos os contadores usam o mesmo contrato de filtro normalizado:
     * `inicio` e `fim` em YYYY-MM-DD no fuso America/Sao_Paulo; quando ausentes,
     * vigora o mês corrente (primeiro a último dia). `fim` é inclusivo e vira
     * exclusivo no dia seguinte na consulta.
     *
     * @return array{periodo:array{inicio:string,fim:string},total:int,pendentes:int}
     */
    public function home(array $query): array
    {
        $query = $this->defaultPeriod($query);
        $filter = $this->filters($query);
        $from = ' FROM ocorrencias o JOIN animais a ON a.id=o.animal_id';

        $stmt = $this->db->prepare('SELECT COUNT(*)' . $from . $filter['sql']);
        $stmt->execute($filter['params']);
        $total = (int) $stmt->fetchColumn();

        $queryPendentes = $query;
        unset($queryPendentes['status']);
        $queryPendentes['andamento'] = 'pendente';
        $pendFilter = $this->filters($queryPendentes);
        $stmt = $this->db->prepare('SELECT COUNT(*)' . $from . $pendFilter['sql']);
        $stmt->execute($pendFilter['params']);
        $pendentes = (int) $stmt->fetchColumn();

        return [
            'periodo' => ['inicio' => $query['inicio'], 'fim' => $query['fim']],
            'total' => $total,
            'pendentes' => $pendentes,
        ];
    }

    /** Public counters accept only a period, never staff selectors. */
    public function publicIndicators(array $query): array
    {
        return $this->home(array_intersect_key($query, array_flip(['inicio', 'fim'])));
    }

    /**
     * Verifica se o usuário possui a permissão de exportar dados pessoais.
     * Consume as mesmas permissões armazenadas em `usuarios.permissoes` e perfis
     * que já as incluem por padrão, sem depender de sessão HTTP (usável pelo
     * gerador de relatórios como defesa em profundidade além do controlador).
     *
     * @return bool
     */
    public function userCanExportPersonal(int $userId): bool
    {
        $stmt = $this->db->prepare('SELECT permissoes, perfil FROM usuarios WHERE id=? AND ativo=1');
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            return false;
        }
        return in_array('dados_pessoais_exportar', PermissionPolicy::forUser($user), true);
    }

    /**
     * Período padrão da home: mês corrente em America/Sao_Paulo, só quando
     * `inicio`/`fim` não foram informados.
     */
    private function defaultPeriod(array $query): array
    {
        $zone = new \DateTimeZone('-03:00');
        $hoje = new \DateTimeImmutable('now', $zone);
        if (empty($query['inicio'])) {
            $query['inicio'] = $hoje->modify('first day of this month')->format('Y-m-d');
        }
        if (empty($query['fim'])) {
            $query['fim'] = $hoje->modify('last day of this month')->format('Y-m-d');
        }
        return $query;
    }

    public function detail(int $id, bool $personal = false): array
    {
        $stmt = $this->db->prepare('SELECT o.*,a.codigo animal_codigo,s.nome status_nome,s.categoria status_categoria,s.ativo status_ativo FROM ocorrencias o JOIN animais a ON a.id=o.animal_id LEFT JOIN status s ON s.id=o.status_id WHERE o.id=?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new ApiError(404, 'NOT_FOUND', 'Ocorrência não encontrada');
        }
        foreach (['id', 'animal_id', 'versao', 'status_id'] as $key) {
            $row[$key] = $row[$key] === null ? null : (int) $row[$key];
        }
        $row['status'] = $row['status_id'] === null ? null : ['id' => $row['status_id'], 'nome' => $row['status_nome'], 'categoria' => $row['status_categoria'], 'ativo' => (bool) $row['status_ativo']];
        unset($row['status_nome'], $row['status_categoria'], $row['status_ativo']);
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
        $progress = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt = $this->db->prepare('SELECT id,autor_id,data,status_anterior_id,status_novo_id,status_anterior_nome,status_novo_nome,categoria_anterior,categoria_nova,descricao FROM status_eventos WHERE ocorrencia_id=? ORDER BY data,id');
        $stmt->execute([$id]);
        $statusHistory = array_map(static function (array $event): array {
            foreach (['id', 'autor_id', 'status_anterior_id', 'status_novo_id'] as $key) {
                $event[$key] = $event[$key] === null ? null : (int) $event[$key];
            }
            return $event;
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
        $forwardings = [];
        if ($personal) {
            $stmt = $this->db->prepare('SELECT id,protocolo,contato_referencia,instituicao,finalidade,autor_id,data FROM repasses_contato WHERE ocorrencia_id=? ORDER BY data,id');
            $stmt->execute([$id]);
            $forwardings = array_map(static function (array $forwarding): array {
                $forwarding['id'] = (int) $forwarding['id'];
                $forwarding['autor_id'] = (int) $forwarding['autor_id'];
                return $forwarding;
            }, $stmt->fetchAll(PDO::FETCH_ASSOC));
        }
        return ['ocorrencia' => $row, 'historico_andamentos' => $progress, 'historico_status' => $statusHistory, 'historico_repasses' => $forwardings];
    }

    public function read(int $id, int $user): array
    {
        $stamp = \VigiRaiva\Support\Clock::now();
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
            if ($category === 'ataque') {
                (new AlertService($this->db))->ensureForOccurrence($id);
            }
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
            $this->db->prepare('INSERT INTO andamentos (ocorrencia_id,autor_id,data,anterior,novo,descricao) VALUES (?,?,?,?,?,?)')->execute([$id, $user, \VigiRaiva\Support\Clock::now(), $current['andamento'], $next, $description === '' ? null : $description]);
            $this->audit($user, 'andamento', 'ocorrencia', $id, ['anterior' => $current['andamento'], 'novo' => $next]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return $this->detail($id, $personal);
    }

    public function status(int $id, array $input, int $user, bool $personal = false): array
    {
        $current = $this->detail($id)['ocorrencia'];
        $version = (int) ($input['versao'] ?? 0);
        if ($version !== $current['versao']) {
            throw new ApiError(409, 'VERSION_CONFLICT', 'Registro alterado por outra pessoa');
        }
        $statusId = filter_var($input['status_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($statusId === false) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Status inválido', ['status_id' => 'Informe o status atual']);
        }
        $stmt = $this->db->prepare('SELECT id,nome,categoria FROM status WHERE id=? AND ativo=1');
        $stmt->execute([$statusId]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$target) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Status inválido', ['status_id' => 'Escolha um status ativo']);
        }
        if ((int) ($current['status_id'] ?? null) === $statusId) {
            return $this->detail($id, $personal);
        }
        if ($current['status_id'] !== null) {
            $previousQuery = $this->db->prepare('SELECT nome,categoria FROM status WHERE id=?');
            $previousQuery->execute([(int) $current['status_id']]);
            $previous = $previousQuery->fetch(PDO::FETCH_ASSOC);
        } else {
            $previous = null;
        }
        $descricao = trim((string) ($input['descricao'] ?? ''));
        $stamp = \VigiRaiva\Support\Clock::now();
        $this->db->beginTransaction();
        try {
            $update = $this->db->prepare('UPDATE ocorrencias SET status_id=?,versao=versao+1 WHERE id=? AND versao=?');
            $update->execute([$statusId, $id, $version]);
            if ($update->rowCount() !== 1) {
                throw new ApiError(409, 'VERSION_CONFLICT', 'Registro alterado por outra pessoa');
            }
            $this->db->prepare('INSERT INTO status_eventos (ocorrencia_id,autor_id,data,status_anterior_id,status_novo_id,status_anterior_nome,status_novo_nome,categoria_anterior,categoria_nova,descricao) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$id, $user, $stamp, $current['status_id'] ?? null, $statusId, $previous['nome'] ?? null, $target['nome'], $previous['categoria'] ?? null, $target['categoria'], $descricao === '' ? null : $descricao]);
            $this->audit($user, 'status', 'ocorrencia', $id, ['status_anterior_id' => $current['status_id'] ?? null, 'status_novo_id' => $statusId]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return $this->detail($id, $personal);
    }

    public function audit(int $user, string $action, string $entity, int $id, array $details): void
    {
        $this->db->prepare('INSERT INTO auditoria (autor_id,acao,entidade,entidade_id,data,detalhes) VALUES (?,?,?,?,?,?)')->execute([$user, $action, $entity, $id, \VigiRaiva\Support\Clock::now(), json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    }
}
