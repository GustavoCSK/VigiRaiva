<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

$root = sys_get_temp_dir() . '/vigi-upload-recovery-' . bin2hex(random_bytes(5));
mkdir($root . '/storage/uploads/ocorrencias', 0770, true);
$db = new PDO('sqlite:' . $root . '/test.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys=ON');
VigiRaiva\Support\Migrator::run($db, dirname(__DIR__) . '/database/migrations');
$orphan = $root . '/storage/uploads/ocorrencias/001-1.webp';
file_put_contents($orphan, 'synthetic orphan from interrupted submission');
$image = imagecreatetruecolor(8, 8);
$photo = $root . '/photo.png';
imagepng($image, $photo);
$files = [['tmp_name' => $photo, 'error' => UPLOAD_ERR_OK]];
$input = ['tipo' => 'avistamento', 'latitude' => '-26.177', 'longitude' => '-50.393', 'origem_localizacao' => 'manual', 'porte' => 'medio', 'agressivo' => '0', 'saude' => 'saudavel', 'em_grupo' => '0'];
$service = new VigiRaiva\Services\OccurrenceService($db, new VigiRaiva\Support\Boundary(dirname(__DIR__) . '/database/boundaries/canoinhas-ciga.geojson'), $root);
$result = $service->create($input, $files, 'upload-recovery-test-1');
if ($result['id'] !== 1 || getimagesize($orphan)[2] !== IMAGETYPE_WEBP || count(glob($root . '/storage/tmp/quarantine/*-001-1.webp')) !== 1) {
    throw new RuntimeException('Interrupted upload was not safely recovered');
}
$again = $service->create($input, $files, 'upload-recovery-test-1');
if ($again['status'] !== 200 || $again['id'] !== 1 || (int) $db->query('SELECT COUNT(*) FROM fotos')->fetchColumn() !== 1) {
    throw new RuntimeException('Recovered retry was not idempotent');
}
echo "OK upload recovery\n";
