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

    public function indicators(?string $month): array
    {
        $month ??= (new \DateTimeImmutable('now', new \DateTimeZone('America/Sao_Paulo')))->format('Y-m');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Mês inválido');
        }
        $zone = new \DateTimeZone('America/Sao_Paulo');
        $start = new \DateTimeImmutable($month . '-01 00:00:00', $zone);
        $end = $start->modify('+1 month');
        $stmt = $this->db->prepare('SELECT COUNT(*) total,SUM(CASE WHEN categoria=\'ataque\' THEN 1 ELSE 0 END) ataques,SUM(CASE WHEN contato=\'mordedura\' THEN 1 ELSE 0 END) mordeduras,SUM(CASE WHEN categoria=\'ataque\' AND contato<>\'mordedura\' THEN 1 ELSE 0 END) outros_contatos,SUM(CASE WHEN categoria=\'avistamento\' THEN 1 ELSE 0 END) avistamentos FROM ocorrencias WHERE enviada_em>=? AND enviada_em<?');
        $stmt->execute([$start->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'), $end->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z')]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $result = ['mes' => $month];
        foreach (['total', 'ataques', 'mordeduras', 'outros_contatos', 'avistamentos'] as $key) {
            $result[$key] = (int) $row[$key];
        }
        $result['nao_lidas'] = (int) $this->db->query('SELECT COUNT(*) FROM ocorrencias WHERE primeira_leitura_em IS NULL')->fetchColumn();
        return $result;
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
}
