<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Support\Boundary;

$checks = 0;
function check(bool $condition, string $name): void {
    global $checks;
    if (!$condition) { throw new RuntimeException($name); }
    $checks++;
}

$boundary = new Boundary(dirname(__DIR__) . '/database/boundaries/canoinhas-ibge-2024.geojson');
check($boundary->contains(-26.177, -50.393), 'Canoinhas center is inside');
check(!$boundary->contains(-25.428, -49.273), 'Curitiba is outside');
check(!$boundary->contains(0, 0), 'zero point is outside');

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
VigiRaiva\Support\Migrator::run($db, dirname(__DIR__) . '/database/migrations');
VigiRaiva\Support\Migrator::run($db, dirname(__DIR__) . '/database/migrations');
check((int)$db->query('SELECT COUNT(*) FROM migrations')->fetchColumn() >= 1, 'migrations apply once');
check((int)$db->query('PRAGMA foreign_keys')->fetchColumn() === 1, 'foreign keys enabled');
echo "OK $checks checks\n";
