<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Support\Boundary;

$root = dirname(__DIR__) . '/database/boundaries';
$municipal = json_decode(file_get_contents($root . '/canoinhas-ciga.geojson'), true, 512, JSON_THROW_ON_ERROR);
$districts = json_decode(file_get_contents($root . '/bairros-ciga.geojson'), true, 512, JSON_THROW_ON_ERROR);
if (($municipal['properties']['source_layer'] ?? null) !== 'canoinhas:limite_municipal' || ($municipal['properties']['geocodigo'] ?? null) !== '4203808') {
    throw new RuntimeException('Municipal CigaGEO provenance missing');
}
if (count($districts['features'] ?? []) !== 15 || ($districts['features'][0]['properties']['id'] ?? null) !== 'bairro.1') {
    throw new RuntimeException('CigaGEO neighborhoods incomplete');
}
$boundary = new Boundary($root . '/canoinhas-ciga.geojson');
if (!$boundary->contains(-26.177, -50.393) || $boundary->contains(-25.428, -49.273)) {
    throw new RuntimeException('CigaGEO boundary failed point checks');
}
$territory = new VigiRaiva\Support\Territory($root);
if ($territory->bairroFor(-26.177, -50.393) !== 'bairro.1' || $territory->bairroFor(-26.305725665, -50.609046884) !== null) {
    throw new RuntimeException('Neighborhood assignment failed');
}
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys=ON');
VigiRaiva\Support\Migrator::run($db, dirname(__DIR__) . '/database/migrations');
$service = new VigiRaiva\Services\OccurrenceService($db, $boundary, dirname(__DIR__));
$input = ['tipo' => 'avistamento', 'latitude' => '-26.177', 'longitude' => '-50.393', 'origem_localizacao' => 'manual', 'porte' => 'medio', 'agressivo' => '0', 'saude' => 'saudavel', 'em_grupo' => '0'];
$service->create($input, [], 'ciga-territory-test-1');
$service->create(array_replace($input, ['latitude' => '-26.305725665', 'longitude' => '-50.609046884']), [], 'ciga-territory-test-2');
$staff = new VigiRaiva\Services\StaffService($db);
if ($staff->list(['bairro' => 'bairro.1'])['total'] !== 1 || $staff->list(['bairro' => 'bairro.2'])['total'] !== 0 || $staff->list(['bairro' => 'sem_bairro'])['total'] !== 1) {
    throw new RuntimeException('Neighborhood occurrence filter failed');
}
$map = new VigiRaiva\Services\AnalyticsService($db, $staff);
if ($map->map(['bairro' => 'bairro.1'])['total'] !== 1 || $map->map(['bairro' => 'bairro.2'])['total'] !== 0 || $map->map(['bairro' => 'sem_bairro'])['total'] !== 1) {
    throw new RuntimeException('Neighborhood map filter failed');
}
if ((int) $db->query('SELECT COUNT(*) FROM fontes_territoriais')->fetchColumn() !== 2) {
    throw new RuntimeException('Territorial database metadata missing');
}
echo "OK CigaGEO territory\n";
