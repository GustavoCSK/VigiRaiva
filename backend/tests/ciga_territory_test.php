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
$overlap = $territory->classify(-26.15906051, -50.41587901222172);
$outside = $territory->classify(-26.163156905, -50.38819032388271);
$rural = $territory->classify(-26.305725665, -50.609046884);
$edge = $municipal['geometry']['coordinates'][0][0];
if ($overlap !== ['bairro_id' => null, 'bairro_estado' => 'ambiguo'] || $outside['bairro_estado'] !== 'fora_municipio' || $rural['bairro_estado'] !== 'sem_cobertura' || $territory->classify($edge[1], $edge[0])['bairro_estado'] === 'fora_municipio') {
    throw new RuntimeException('Territory classification policy failed');
}
$reversed = new VigiRaiva\Support\Territory($root, array_reverse($districts['features']));
if ($reversed->classify(-26.15906051, -50.41587901222172) !== $overlap) {
    throw new RuntimeException('Classification depends on GeoJSON order');
}
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys=ON');
VigiRaiva\Support\Migrator::run($db, dirname(__DIR__) . '/database/migrations');
$service = new VigiRaiva\Services\OccurrenceService($db, $boundary, dirname(__DIR__));
$input = ['tipo' => 'avistamento', 'latitude' => '-26.177', 'longitude' => '-50.393', 'origem_localizacao' => 'manual', 'porte' => 'medio', 'agressivo' => '0', 'saude' => 'saudavel', 'em_grupo' => '0'];
$service->create($input, [], 'ciga-territory-test-1');
$service->create(array_replace($input, ['latitude' => '-26.305725665', 'longitude' => '-50.609046884']), [], 'ciga-territory-test-2');
$service->create(array_replace($input, ['latitude' => '-26.15906051', 'longitude' => '-50.41587901222172']), [], 'ciga-territory-test-3');
$staff = new VigiRaiva\Services\StaffService($db);
if ($staff->list(['bairro' => 'bairro.1'])['total'] !== 1 || $staff->list(['bairro' => 'bairro.2'])['total'] !== 0 || $staff->list(['bairro' => 'sem_bairro'])['total'] !== 2 || $staff->list(['bairro_estado' => 'ambiguo'])['total'] !== 1 || $staff->list(['bairro_estado' => 'sem_cobertura'])['total'] !== 1) {
    throw new RuntimeException('Neighborhood occurrence filter failed');
}
$map = new VigiRaiva\Services\AnalyticsService($db, $staff);
if ($map->map(['bairro' => 'bairro.1'])['total'] !== 1 || $map->map(['bairro' => 'bairro.2'])['total'] !== 0 || $map->map(['bairro' => 'sem_bairro'])['total'] !== 2 || $map->map(['bairro_estado' => 'ambiguo'])['total'] !== 1) {
    throw new RuntimeException('Neighborhood map filter failed');
}
if ((int) $db->query('SELECT COUNT(*) FROM fontes_territoriais')->fetchColumn() !== 2) {
    throw new RuntimeException('Territorial database metadata missing');
}
echo "OK CigaGEO territory\n";
