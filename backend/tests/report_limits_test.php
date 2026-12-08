<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Support\ApiError;
use VigiRaiva\Support\Boundary;
use VigiRaiva\Support\Migrator;
use VigiRaiva\Services\OccurrenceService;
use VigiRaiva\Services\ReportService;
use VigiRaiva\Services\StaffService;

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys=ON');
Migrator::run($db, dirname(__DIR__) . '/database/migrations');
$root = sys_get_temp_dir() . '/vigi-report-limit-' . bin2hex(random_bytes(5));
mkdir($root);
$image = imagecreatetruecolor(8, 8);
$photo = $root . '/photo.png';
imagepng($image, $photo);
$input = ['tipo' => 'avistamento', 'latitude' => '-26.177', 'longitude' => '-50.393', 'origem_localizacao' => 'manual', 'porte' => 'medio', 'agressivo' => '0', 'saude' => 'saudavel', 'em_grupo' => '0'];
$occurrences = new OccurrenceService($db, new Boundary(dirname(__DIR__) . '/database/boundaries/canoinhas-ciga.geojson'), $root);
foreach ([1, 2] as $index) {
    $occurrences->create($input, [['tmp_name' => $photo, 'error' => UPLOAD_ERR_OK]], 'report-limit-test-' . $index);
}
$reports = new ReportService($db, new StaffService($db), $root);
$expectLimit = static function (string $name, array $request) use ($reports): void {
    try {
        $reports->generate($request);
        throw new RuntimeException($name . ' was not enforced');
    } catch (ApiError $error) {
        if ($error->status !== 422 || $error->errorCode !== 'REPORT_TOO_LARGE') {
            throw $error;
        }
    }
};
putenv('REPORT_MAX_OCCURRENCES=1');
$expectLimit('occurrence count', []);
$filtered = $reports->generate(['filtros' => ['protocolo' => 'OC-000001']]);
if (!str_contains($filtered, 'Total: 1')) {
    throw new RuntimeException('Refined filter did not export within limit');
}
putenv('REPORT_MAX_OCCURRENCES=2');
putenv('REPORT_MAX_PHOTOS=1');
$expectLimit('photo count', ['incluir_fotos' => true]);
putenv('REPORT_MAX_PHOTOS=2');
putenv('REPORT_MAX_PHOTO_BYTES=1');
$expectLimit('photo bytes', ['incluir_fotos' => true]);
putenv('REPORT_MAX_PHOTO_BYTES=1000000');
putenv('REPORT_MAX_PHOTO_PIXELS=1');
$expectLimit('photo pixels', ['incluir_fotos' => true]);
putenv('REPORT_MAX_PHOTO_PIXELS=128');
$pdf = $reports->generate(['incluir_fotos' => true]);
if (substr_count($pdf, '/Subtype /Image') !== 2) {
    throw new RuntimeException('Export at exact limits lost photos');
}
echo "OK report limits\n";
