<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Services\ReportService;
use VigiRaiva\Services\StaffService;
use VigiRaiva\Support\Migrator;

$root = sys_get_temp_dir() . '/vigi-report-bench-' . bin2hex(random_bytes(5));
mkdir($root . '/storage/uploads/ocorrencias', 0770, true);
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys=ON');
Migrator::run($db, dirname(__DIR__) . '/database/migrations');
$db->exec("INSERT INTO animais (codigo) VALUES ('AN-000001')");
$insert = $db->prepare("INSERT INTO ocorrencias (protocolo,animal_id,tipo,categoria,enviada_em,latitude,longitude,bairro_id,bairro_estado,origem_localizacao,porte,agressivo,saude,em_grupo) VALUES (?,1,'avistamento','avistamento','2026-11-29T00:00:00Z',-26.177,-50.393,'bairro.1','determinado','manual','medio',0,'saudavel',0)");
$photo = $db->prepare('INSERT INTO fotos (ocorrencia_id,sequencia,caminho) VALUES (?,?,?)');
$image = imagecreatetruecolor(400, 400);
$db->beginTransaction();
for ($id = 1; $id <= 500; $id++) {
    $insert->execute([sprintf('OC-%06d', $id)]);
    if ($id <= 50) {
        $relative = 'storage/uploads/ocorrencias/' . sprintf('%03d', $id) . '-1.webp';
        imagewebp($image, $root . '/' . $relative, 82);
        $photo->execute([$id, 1, $relative]);
    }
}
$db->commit();
putenv('REPORT_MAX_OCCURRENCES=500');
putenv('REPORT_MAX_PHOTOS=50');
putenv('REPORT_MAX_PHOTO_PIXELS=8000000');
$started = microtime(true);
$pdf = (new ReportService($db, new StaffService($db), $root))->generate(['incluir_fotos' => true, 'incluir_mapa' => true]);
$seconds = microtime(true) - $started;
if (substr_count($pdf, '/Subtype /Image') !== 50 || !str_contains($pdf, 'Total: 500')) {
    throw new RuntimeException('Benchmark export was truncated');
}
echo json_encode(['occurrences' => 500, 'photos' => 50, 'photo_pixels' => 8000000, 'seconds' => round($seconds, 3), 'peak_memory_bytes' => memory_get_peak_usage(true), 'pdf_bytes' => strlen($pdf)], JSON_THROW_ON_ERROR), "\n";
foreach (glob($root . '/storage/uploads/ocorrencias/*.webp') as $file) {
    unlink($file);
}
rmdir($root . '/storage/uploads/ocorrencias');
rmdir($root . '/storage/uploads');
rmdir($root . '/storage');
rmdir($root);
