<?php
declare(strict_types=1);
namespace VigiRaiva\Support;

use PDO;

final class TerritoryBackfill
{
    /** Caller owns a transaction. Manually classified records are never changed. */
    public static function run(PDO $db, Territory $territory): int
    {
        $rows = $db->query("SELECT id,latitude,longitude FROM ocorrencias WHERE bairro_estado <> 'manual'")->fetchAll(PDO::FETCH_ASSOC);
        $update = $db->prepare("UPDATE ocorrencias SET bairro_id=?,bairro_estado=? WHERE id=? AND bairro_estado <> 'manual'");
        foreach ($rows as $row) {
            $classification = $territory->classify((float) $row['latitude'], (float) $row['longitude']);
            $update->execute([$classification['bairro_id'], $classification['bairro_estado'], (int) $row['id']]);
        }
        return count($rows);
    }
}
