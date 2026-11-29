<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys=ON');
$migrations = dirname(__DIR__) . '/database/migrations';
$initial = sys_get_temp_dir() . '/vigi-migrations-' . bin2hex(random_bytes(5));
mkdir($initial);
foreach (['001_initial.sql', '002_ciga_territory.sql'] as $name) {
    copy($migrations . '/' . $name, $initial . '/' . $name);
}
VigiRaiva\Support\Migrator::run($db, $initial);
$db->exec('INSERT INTO animais DEFAULT VALUES');
$insert = $db->prepare("INSERT INTO ocorrencias (animal_id,tipo,categoria,enviada_em,latitude,longitude,bairro_id,origem_localizacao,porte,agressivo,saude,em_grupo) VALUES (1,'avistamento','avistamento','2026-11-29T00:00:00Z',?,?,?,'manual','medio',0,'saudavel',0)");
$insert->execute([-26.177, -50.393, 'bairro.4']);
$insert->execute([-26.15906051, -50.41587901222172, 'bairro.4']);
$insert->execute([-26.305725665, -50.609046884, 'bairro.1']);
VigiRaiva\Support\Migrator::run($db, $migrations);
$rows = $db->query('SELECT bairro_id,bairro_estado FROM ocorrencias ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
if ($rows !== [
    ['bairro_id' => 'bairro.1', 'bairro_estado' => 'determinado'],
    ['bairro_id' => null, 'bairro_estado' => 'ambiguo'],
    ['bairro_id' => null, 'bairro_estado' => 'sem_cobertura'],
]) {
    throw new RuntimeException('Migration did not correct arbitrary neighborhood links');
}
$db->exec("UPDATE ocorrencias SET bairro_id='bairro.15',bairro_estado='manual' WHERE id=1");
$db->beginTransaction();
VigiRaiva\Support\TerritoryBackfill::run($db, new VigiRaiva\Support\Territory(dirname(__DIR__) . '/database/boundaries'));
$db->commit();
$manual = $db->query('SELECT bairro_id,bairro_estado FROM ocorrencias WHERE id=1')->fetch(PDO::FETCH_ASSOC);
if ($manual !== ['bairro_id' => 'bairro.15', 'bairro_estado' => 'manual']) {
    throw new RuntimeException('Manual neighborhood decision was overwritten');
}
foreach (glob($initial . '/*.sql') as $file) {
    unlink($file);
}
rmdir($initial);
echo "OK neighborhood corrective migration\n";
