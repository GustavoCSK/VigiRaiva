<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

[$script, $root, $photo, $key, $mode] = $argv;
if ($mode === 'reconcile') {
    $lock = VigiRaiva\Support\UploadGuard::acquire($root);
    try {
        $inspection = VigiRaiva\Support\UploadGuard::inspect(database(), $root, true);
    } finally {
        VigiRaiva\Support\UploadGuard::release($lock);
    }
    echo json_encode($inspection, JSON_THROW_ON_ERROR), "\n";
    exit(0);
}
$callback = $mode === 'crash' ? static function (): void { exit(70); } : null;
$service = new VigiRaiva\Services\OccurrenceService(
    database(),
    new VigiRaiva\Support\Boundary(dirname(__DIR__) . '/database/boundaries/canoinhas-ciga.geojson'),
    $root,
    $callback,
);
$input = ['tipo' => 'avistamento', 'latitude' => '-26.177', 'longitude' => '-50.393', 'origem_localizacao' => 'manual', 'porte' => 'medio', 'agressivo' => '0', 'saude' => 'saudavel', 'em_grupo' => '0'];
echo json_encode($service->create($input, [['tmp_name' => $photo, 'error' => UPLOAD_ERR_OK]], $key), JSON_THROW_ON_ERROR), "\n";
