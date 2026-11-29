<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Support\Territory;

$db = database();
VigiRaiva\Support\Migrator::run($db, dirname(__DIR__) . '/database/migrations');
$territory = new Territory(dirname(__DIR__) . '/database/boundaries');
$rows = $db->query('SELECT id,latitude,longitude FROM ocorrencias')->fetchAll(PDO::FETCH_ASSOC);
$update = $db->prepare('UPDATE ocorrencias SET bairro_id=? WHERE id=?');
$db->beginTransaction();
try {
    foreach ($rows as $row) {
        $update->execute([$territory->bairroFor((float) $row['latitude'], (float) $row['longitude']), (int) $row['id']]);
    }
    $db->commit();
} catch (Throwable $error) {
    $db->rollBack();
    throw $error;
}
echo 'Bairros recalculados para ' . count($rows) . " ocorrências\n";
