<?php
declare(strict_types=1);
namespace VigiRaiva\Services;

use PDO;
use VigiRaiva\Support\ApiError;

final class AnalyticsService
{
    public function __construct(private PDO $db, private StaffService $staff)
    {
    }

    public function indicators(?string $month, ?string $serie = null): array
    {
        if ($serie !== null) {
            if (!preg_match('/^(12|6|3|24)$/', $serie)) {
                throw new ApiError(422, 'VALIDATION_ERROR', 'Série inválida', ['serie' => 'Use 3, 6, 12 ou 24']);
            }
            return $this->monthlySeries((int) $serie);
        }
        $month ??= (new \DateTimeImmutable('now', new \DateTimeZone('-03:00')))->format('Y-m');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Mês inválido');
        }
        $zone = new \DateTimeZone('-03:00');
        $start = new \DateTimeImmutable($month . '-01 00:00:00', $zone);
        $end = $start->modify('+1 month');
        $stmt = $this->db->prepare('SELECT COUNT(*) total,SUM(CASE WHEN categoria=\'ataque\' THEN 1 ELSE 0 END) ataques,SUM(CASE WHEN contato=\'mordedura\' THEN 1 ELSE 0 END) mordeduras,SUM(CASE WHEN categoria=\'ataque\' AND contato<>\'mordedura\' THEN 1 ELSE 0 END) outros_contatos,SUM(CASE WHEN categoria=\'avistamento\' THEN 1 ELSE 0 END) avistamentos FROM ocorrencias WHERE datetime(enviada_em)>=datetime(?) AND datetime(enviada_em)<datetime(?)');
        $stmt->execute([$start->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'), $end->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z')]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $result = ['mes' => $month];
        foreach (['total', 'ataques', 'mordeduras', 'outros_contatos', 'avistamentos'] as $key) {
            $result[$key] = (int) $row[$key];
        }
        $result['nao_lidas'] = (int) $this->db->query('SELECT COUNT(*) FROM ocorrencias WHERE primeira_leitura_em IS NULL')->fetchColumn();
        return $result;
    }

    private function monthlySeries(int $months): array
    {
        $zone = new \DateTimeZone('-03:00');
        $utc = new \DateTimeZone('UTC');
        $now = new \DateTimeImmutable('now', $zone);

        $registered = [];
        $attacks = [];
        $sightings = [];
        $stmt = $this->db->prepare('SELECT protocolo, categoria, enviada_em FROM ocorrencias');
        $stmt->execute();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $occ) {
            $mes = (new \DateTimeImmutable($occ['enviada_em'], $utc))->setTimezone($zone)->format('Y-m');
            if (!isset($registered[$mes])) {
                $registered[$mes] = 0;
                $attacks[$mes] = 0;
                $sightings[$mes] = 0;
            }
            $registered[$mes]++;
            if ($occ['categoria'] === 'ataque') {
                $attacks[$mes]++;
            } elseif ($occ['categoria'] === 'avistamento') {
                $sightings[$mes]++;
            }
        }

        $closed = [];
        $seen = [];
        $stmt = $this->db->prepare('SELECT se.data, o.protocolo FROM status_eventos se JOIN ocorrencias o ON o.id = se.ocorrencia_id WHERE se.categoria_nova = ? ORDER BY se.id');
        $stmt->execute(['fechado']);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $mes = (new \DateTimeImmutable($c['data'], $utc))->setTimezone($zone)->format('Y-m');
            $key = $c['protocolo'] . '|' . $mes;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            if (!isset($closed[$mes])) {
                $closed[$mes] = 0;
            }
            $closed[$mes]++;
        }

        $series = [];
        $cursor = $now;
        for ($i = $months - 1; $i >= 0; $i--) {
            $mes = $cursor->format('Y-m');
            $series[] = [
                'mes' => $mes,
                'registradas' => (int) ($registered[$mes] ?? 0),
                'ataques' => (int) ($attacks[$mes] ?? 0),
                'avistamentos' => (int) ($sightings[$mes] ?? 0),
                'fechadas' => (int) ($closed[$mes] ?? 0),
            ];
            $cursor = $cursor->modify('-1 month');
        }
        return ['serie' => $series, 'total_meses' => $months];
    }

    public function map(array $query): array
    {
        $mode = $query['modo'] ?? 'ambos';
        if (!in_array($mode, ['ataques', 'avistamentos', 'ambos'], true)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Modo inválido');
        }
        $filter = $this->staff->filters(array_intersect_key($query, array_flip(['inicio', 'fim', 'bairro', 'bairro_estado'])));
        $conditions = $filter['sql'];
        $params = $filter['params'];
        if ($mode !== 'ambos') {
            $conditions .= ($conditions ? ' AND ' : ' WHERE ') . 'o.categoria=?';
            $params[] = $mode === 'ataques' ? 'ataque' : 'avistamento';
        }
        $stmt = $this->db->prepare('SELECT o.id,o.latitude,o.longitude,o.bairro_id,o.bairro_estado FROM ocorrencias o JOIN animais a ON a.id=o.animal_id' . $conditions . ' ORDER BY o.id');
        $stmt->execute($params);
        $points = array_map(static fn($row) => ['id' => (int) $row['id'], 'latitude' => (float) $row['latitude'], 'longitude' => (float) $row['longitude'], 'bairro_id' => $row['bairro_id'], 'bairro_estado' => $row['bairro_estado'], 'peso' => 1], $stmt->fetchAll(PDO::FETCH_ASSOC));
        return ['modo' => $mode, 'total' => count($points), 'pontos' => $points];
    }

    /**
     * Resumo do período (ALT-04). Categorias colapsíveis: geral, evolução
     * temporal, classificação, distribuição territorial (mapa de calor) e
     * animais. Métricas de registro (enviada_em) separadas de fechamentos
     * (status_eventos). Filtro pelo contrato normalizado de StaffService:
     * início/fim em YYYY-MM-DD no fuso America/Sao_Paulo; fim inclusivo vira
     * exclusivo no dia seguinte. Período ausente = mês corrente.
     *
     * @return array{periodo:array{inicio:string,fim:string},geral:array{total:int,pendentes:int,concluidos:int},temporal:list<array>,classificacao:array,territorial:array{total:int,pontos:list<array>},animais:list<array>}
     */
    public function summary(array $query): array
    {
        [$inicio, $fim] = $this->periodDates($query);
        $query['inicio'] = $inicio->format('Y-m-d');
        $query['fim'] = $fim->format('Y-m-d');
        $filter = $this->staff->filters($query);
        $from = ' FROM ocorrencias o JOIN animais a ON a.id=o.animal_id';

        $stmt = $this->db->prepare('SELECT COUNT(*) total,
            SUM(CASE WHEN o.andamento=\'pendente\' THEN 1 ELSE 0 END) pendentes,
            SUM(CASE WHEN o.andamento=\'concluido\' THEN 1 ELSE 0 END) concluidos' . $from . $filter['sql']);
        $stmt->execute($filter['params']);
        $geral = $stmt->fetch(PDO::FETCH_ASSOC);

        $temporal = $this->temporalSeries($filter);
        $fechadas = $this->closureSeries($inicio, $fim, $query);
        $meses = [];
        foreach ($temporal as $row) {
            $meses[$row['mes']] = $row;
        }
        foreach ($fechadas as $mes => $total) {
            if (!isset($meses[$mes])) {
                $meses[$mes] = ['mes' => $mes, 'registradas' => 0, 'ataques' => 0, 'avistamentos' => 0, 'fechadas' => 0];
            }
            $meses[$mes]['fechadas'] = (int) $total;
        }
        ksort($meses);

        $classificacao = $this->classificationBreakdown($from, $filter);
        $territorial = $this->territorialPoints($filter);
        $animais = $this->topAnimals($from, $filter);

        return [
            'periodo' => ['inicio' => $inicio->format('Y-m-d'), 'fim' => $fim->format('Y-m-d')],
            'geral' => [
                'total' => (int) $geral['total'],
                'pendentes' => (int) $geral['pendentes'],
                'concluidos' => (int) $geral['concluidos'],
            ],
            'temporal' => array_values($meses),
            'classificacao' => $classificacao,
            'territorial' => $territorial,
            'animais' => $animais,
        ];
    }

    /**
     * Datas efetivas do filtro (America/Sao_Paulo). Período ausente = mês
     * corrente. Data inválida lança 422.
     *
     * @return array{\DateTimeImmutable,\DateTimeImmutable}
     */
    private function periodDates(array $query): array
    {
        $zone = new \DateTimeZone('-03:00');
        $hoje = new \DateTimeImmutable('now', $zone);
        $inicio = empty($query['inicio']) ? $hoje->modify('first day of this month') : $this->parseDate($query['inicio'], 'inicio', $zone);
        $fim = empty($query['fim']) ? $hoje->modify('last day of this month') : $this->parseDate($query['fim'], 'fim', $zone);
        return [$inicio, $fim];
    }

    private function parseDate(string $value, string $key, \DateTimeZone $zone): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, $zone);
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Data inválida', [$key => 'Use AAAA-MM-DD']);
        }
        return $date;
    }

    /**
     * Séries de registro por mês (data de registro = enviada_em) dentro do período.
     *
     * @return list<array{mes:string,registradas:int,ataques:int,avistamentos:int}>
     */
    private function temporalSeries(array $filter): array
    {
        $stmt = $this->db->prepare('SELECT o.categoria categoria, o.enviada_em enviada_em' .
            ' FROM ocorrencias o JOIN animais a ON a.id=o.animal_id' . $filter['sql']);
        $stmt->execute($filter['params']);
        $zone = new \DateTimeZone('-03:00');
        $utc = new \DateTimeZone('UTC');
        $series = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $mes = (new \DateTimeImmutable($row['enviada_em'], $utc))->setTimezone($zone)->format('Y-m');
            if (!isset($series[$mes])) {
                $series[$mes] = ['mes' => $mes, 'registradas' => 0, 'ataques' => 0, 'avistamentos' => 0];
            }
            $series[$mes]['registradas']++;
            if ($row['categoria'] === 'ataque') {
                $series[$mes]['ataques']++;
            } elseif ($row['categoria'] === 'avistamento') {
                $series[$mes]['avistamentos']++;
            }
        }
        return array_values($series);
    }

    /**
     * Fechamentos por mês da data de fechamento (status_eventos), dentro do período.
     * Métrica distinta da data de registro.
     *
     * @return array<string,int>
     */
    private function closureSeries(\DateTimeImmutable $inicio, \DateTimeImmutable $fim, array $query): array
    {
        $start = $inicio->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
        $end = $fim->modify('+1 day')->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
        unset($query['inicio'], $query['fim']);
        $filter = $this->staff->filters($query);
        $stmt = $this->db->prepare('SELECT se.data FROM status_eventos se
            JOIN ocorrencias o ON o.id=se.ocorrencia_id JOIN animais a ON a.id=o.animal_id' .
            $filter['sql'] . ($filter['sql'] ? ' AND ' : ' WHERE ') .
            'se.categoria_nova = \'fechado\' AND datetime(se.data) >= datetime(?) AND datetime(se.data) < datetime(?)');
        $stmt->execute([...$filter['params'], $start, $end]);
        $zone = new \DateTimeZone('-03:00');
        $utc = new \DateTimeZone('UTC');
        $series = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $mes = (new \DateTimeImmutable($row['data'], $utc))->setTimezone($zone)->format('Y-m');
            $series[$mes] = ($series[$mes] ?? 0) + 1;
        }
        return $series;
    }

    private function classificationBreakdown(string $from, array $filter): array
    {
        $stmt = $this->db->prepare('SELECT o.categoria categoria, o.contato contato, COUNT(*) total' . $from . $filter['sql'] . ' GROUP BY o.categoria, o.contato ORDER BY o.categoria, o.contato');
        $stmt->execute($filter['params']);
        $porCategoria = [];
        $contatosAtaque = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $entrada = ['categoria' => $row['categoria'], 'contato' => $row['contato'], 'total' => (int) $row['total']];
            $porCategoria[$row['categoria']] = (($porCategoria[$row['categoria']] ?? 0) + (int) $row['total']);
            if ($row['categoria'] === 'ataque' && $row['contato'] !== null) {
                $contatosAtaque[$row['contato']] = (($contatosAtaque[$row['contato']] ?? 0) + (int) $row['total']);
            }
        }
        return [
            'por_categoria' => array_map(static fn(string $categoria, int $total) => ['categoria' => $categoria, 'total' => $total],
                array_keys($porCategoria), array_values($porCategoria)),
            'contatos_ataque' => array_map(static fn(string $contato, int $total) => ['contato' => $contato, 'total' => $total],
                array_keys($contatosAtaque), array_values($contatosAtaque)),
        ];
    }

    /**
     * Pontos do mapa de calor: peso igual (1) por ocorrência, sem serviço externo.
     * Reusa os mesmos filtros normalizados do resumo e do mapa.
     */
    private function territorialPoints(array $filter): array
    {
        $stmt = $this->db->prepare('SELECT o.latitude, o.longitude FROM ocorrencias o JOIN animais a ON a.id=o.animal_id' . $filter['sql']);
        $stmt->execute($filter['params']);
        $pontos = array_map(static fn($row) => ['latitude' => (float) $row['latitude'], 'longitude' => (float) $row['longitude'], 'peso' => 1], $stmt->fetchAll(PDO::FETCH_ASSOC));
        return ['total' => count($pontos), 'pontos' => $pontos];
    }

    private function topAnimals(string $from, array $filter): array
    {
        $stmt = $this->db->prepare('SELECT a.codigo codigo, COUNT(*) total' . $from . $filter['sql'] . ' GROUP BY a.id ORDER BY total DESC, a.codigo ASC LIMIT 10');
        $stmt->execute($filter['params']);
        return array_map(static fn($row) => ['codigo' => $row['codigo'], 'total' => (int) $row['total']], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }
}
