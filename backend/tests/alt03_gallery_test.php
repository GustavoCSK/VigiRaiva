<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Services\{AnimalService, OccurrenceService, StaffService};
use VigiRaiva\Support\{ApiError, Boundary, Migrator};

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
Migrator::run($db, dirname(__DIR__) . '/database/migrations');
$occurrences = new OccurrenceService(
    $db,
    new Boundary(dirname(__DIR__) . '/database/boundaries/canoinhas-ciga.geojson'),
    dirname(__DIR__)
);
$data = ['tipo' => 'avistamento', 'latitude' => '-26.177', 'longitude' => '-50.393',
    'origem_localizacao' => 'manual', 'porte' => 'medio', 'agressivo' => '0',
    'saude' => 'saudavel', 'em_grupo' => '0'];
$first = $occurrences->create($data, [], 'synthetic-gallery-0001');
$second = $occurrences->create($data, [], 'synthetic-gallery-0002');
$animal = static function (int $id) use ($db): int {
    $stmt = $db->prepare('SELECT animal_id FROM ocorrencias WHERE id=?');
    $stmt->execute([$id]);
    return (int) $stmt->fetchColumn();
};
$firstAnimal = $animal($first['id']);
$secondAnimal = $animal($second['id']);
$insert = $db->prepare('INSERT INTO fotos (ocorrencia_id,sequencia,caminho) VALUES (?,?,?)');
$insert->execute([$first['id'], 1, 'storage/uploads/ocorrencias/001-1.webp']);
$insert->execute([$first['id'], 2, 'storage/uploads/ocorrencias/001-2.webp']);
$insert->execute([$second['id'], 1, 'storage/uploads/ocorrencias/002-1.webp']);
$gallery = new AnimalService($db, new StaffService($db));

$page = $gallery->photos($firstAnimal, ['pagina' => '1', 'limite' => '1']);
if ($page['total'] !== 2 || count($page['items']) !== 1 || $page['items'][0]['sequencia'] !== 1 ||
    $page['items'][0]['url'] !== '/api/imagens/' . $page['items'][0]['foto_id']) {
    throw new RuntimeException('Gallery pagination or authenticated URL is incorrect');
}
$page2 = $gallery->photos($firstAnimal, ['pagina' => '2', 'limite' => '1']);
if ($page2['total'] !== 2 || $page2['items'][0]['sequencia'] !== 2 ||
    $page2['items'][0]['ocorrencia_id'] !== $first['id']) {
    throw new RuntimeException('Gallery provenance or second page is incorrect');
}
$db->prepare('UPDATE ocorrencias SET animal_id=? WHERE id=?')->execute([$firstAnimal, $second['id']]);
if ($gallery->photos($firstAnimal, [])['total'] !== 3 || $gallery->photos($secondAnimal, [])['total'] !== 0) {
    throw new RuntimeException('Gallery did not follow current animal association');
}
$db->prepare('UPDATE ocorrencias SET animal_id=? WHERE id=?')->execute([$secondAnimal, $second['id']]);
if ($gallery->photos($firstAnimal, [])['total'] !== 2 || $gallery->photos($secondAnimal, [])['total'] !== 1) {
    throw new RuntimeException('Gallery did not follow corrected animal association');
}
try {
    $gallery->photos($firstAnimal, ['limite' => '0']);
    throw new RuntimeException('Invalid limit accepted');
} catch (ApiError $error) {
    if ($error->status !== 422) { throw $error; }
}
echo "ALT-03 gallery: PASS\n";
