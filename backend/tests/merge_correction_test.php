<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Services\AnimalService;
use VigiRaiva\Services\OccurrenceService;
use VigiRaiva\Services\StaffService;
use VigiRaiva\Support\ApiError;
use VigiRaiva\Support\Boundary;
use VigiRaiva\Support\Migrator;

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
Migrator::run($db, dirname(__DIR__) . '/database/migrations');
$db->prepare('INSERT INTO usuarios (usuario,senha_hash) VALUES (?,?)')->execute(['synthetic-merge', password_hash('synthetic-password-123', PASSWORD_DEFAULT)]);
$userId = (int) $db->lastInsertId();
$occurrences = new OccurrenceService($db, new Boundary(dirname(__DIR__) . '/database/boundaries/canoinhas-ciga.geojson'), dirname(__DIR__));
$data = ['tipo' => 'avistamento', 'latitude' => '-26.177', 'longitude' => '-50.393', 'origem_localizacao' => 'manual', 'porte' => 'medio', 'agressivo' => '0', 'saude' => 'saudavel', 'em_grupo' => '0'];
$first = $occurrences->create($data, [], 'synthetic-merge-key-0001');
$second = $occurrences->create($data, [], 'synthetic-merge-key-0002');
$unrelated = $occurrences->create($data, [], 'synthetic-merge-key-0003');
$staff = new StaffService($db);
$animals = new AnimalService($db, $staff);
$animalId = static function (int $id) use ($db): int {
    $stmt = $db->prepare('SELECT animal_id FROM ocorrencias WHERE id=?');
    $stmt->execute([$id]);
    return (int) $stmt->fetchColumn();
};
$keep = $animalId($first['id']);
$source = $animalId($second['id']);
$unrelatedAnimal = $animalId($unrelated['id']);
$db->prepare('INSERT INTO fotos (ocorrencia_id,sequencia,caminho) VALUES (?,?,?)')->execute([$first['id'], 1, 'storage/uploads/ocorrencias/synthetic-keep.webp']);
$db->prepare('INSERT INTO fotos (ocorrencia_id,sequencia,caminho) VALUES (?,?,?)')->execute([$second['id'], 1, 'storage/uploads/ocorrencias/synthetic-source.webp']);
$gallery = new AnimalService($db, $staff);
$sourcePhotoId = $gallery->photos($source, [])['items'][0]['foto_id'];
$merge = $animals->merge(['manter_id' => $keep, 'mesclar_ids' => [$source], 'versoes' => [(string) $keep => 1, (string) $source => 1], 'resolucao' => ['houve_ataque' => null, 'vacinado' => null, 'castrado' => null]], $userId);
if ($gallery->photos($keep, [])['total'] !== 2 || $gallery->photos($source, [])['total'] !== 0) {
    throw new RuntimeException('Gallery did not follow occurrence links after animal merge');
}
try {
    $animals->correct($merge['unificacao_id'], ['animal_destino_id' => $source, 'ocorrencia_ids' => [$unrelated['id']], 'motivo' => 'synthetic test', 'versao' => 2], $userId);
    throw new RuntimeException('Unrelated correction was accepted');
} catch (ApiError $error) {
    if ($error->status !== 422) { throw $error; }
}
if ($animalId($unrelated['id']) !== $unrelatedAnimal || $animalId($second['id']) !== $keep || $animals->detail($source)['animal']['mesclado_em'] != $keep) {
    throw new RuntimeException('Rejected correction changed links or animal state');
}
$corrected = $animals->correct($merge['unificacao_id'], ['animal_destino_id' => $source, 'ocorrencia_ids' => [$second['id']], 'motivo' => 'synthetic correction', 'versao' => 2], $userId);
if ($corrected['animal_destino_id'] !== $source || $animalId($second['id']) !== $source || $animalId($unrelated['id']) !== $unrelatedAnimal) {
    throw new RuntimeException('Valid correction did not restore the original link');
}
if ($gallery->photos($keep, [])['total'] !== 1 || $gallery->photos($source, [])['items'][0]['foto_id'] !== $sourcePhotoId) {
    throw new RuntimeException('Gallery did not move the same photo after merge correction');
}
echo "OK merge correction scope\n";
