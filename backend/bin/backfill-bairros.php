<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Support\Territory;
use VigiRaiva\Support\TerritoryBackfill;

$db = database();
VigiRaiva\Support\Migrator::run($db, dirname(__DIR__) . '/database/migrations');
$territory = new Territory(dirname(__DIR__) . '/database/boundaries');
$db->beginTransaction();
try {
    $count = TerritoryBackfill::run($db, $territory);
    $db->commit();
} catch (Throwable $error) {
    $db->rollBack();
    throw $error;
}
echo 'Bairros recalculados para ' . $count . " ocorrências\n";
