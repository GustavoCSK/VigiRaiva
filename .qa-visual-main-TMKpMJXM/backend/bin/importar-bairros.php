<?php

declare(strict_types=1);

/**
 * Importa os polígonos dos bairros (GeoJSON FeatureCollection) para a tabela
 * bairro. Cada Feature precisa da propriedade "nome" (ou "name"/"NOME") e de
 * uma geometria Polygon ou MultiPolygon em WGS84 (longitude, latitude).
 *
 * Bairros com o mesmo nome são atualizados; os demais são inseridos.
 *
 * Uso: php backend/bin/importar-bairros.php [caminho.geojson]
 *      (padrão: backend/database/bairros.geojson)
 */

use App\Services\GeoService;

if (PHP_SAPI !== 'cli') {
    exit('Execute pelo terminal.');
}

/** @var App\Core\Container $container */
$container = require __DIR__ . '/../bootstrap.php';

$arquivo = $argv[1] ?? __DIR__ . '/../database/bairros.geojson';
if (!is_file($arquivo)) {
    fwrite(STDERR, "Arquivo não encontrado: {$arquivo}\n");
    exit(1);
}

try {
    $geoService = $container->obter(GeoService::class);
    $total = $geoService->importarGeoJson((string) file_get_contents($arquivo));
    echo "Bairros importados/atualizados: {$total}\n";

    // Registros antigos podem ter caído em "bairro não identificado".
    $alterados = $geoService->recalcularBairrosDosRegistros();
    echo "Registros com bairro recalculado: {$alterados}\n";
} catch (InvalidArgumentException $erro) {
    fwrite(STDERR, $erro->getMessage() . "\n");
    exit(1);
}
