<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Services\AnalyticsService;
use VigiRaiva\Services\ReportService;
use VigiRaiva\Services\StaffService;
use VigiRaiva\Support\Migrator;

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
Migrator::run($db, dirname(__DIR__) . '/database/migrations');

$insertAnimal = $db->prepare("INSERT INTO animais (codigo,situacao,versao) VALUES (?, 'provisorio', 1)");
$insertOccurrence = $db->prepare(
    "INSERT INTO ocorrencias (protocolo,animal_id,tipo,categoria,contato,enviada_em,latitude,longitude,origem_localizacao,porte,agressivo,saude,em_grupo,nome,telefone,cpf,andamento,versao,bairro_id,bairro_estado)
     VALUES (?,?,?, ?, ?, ?, ?, ?, 'manual', 'medio', 0, 'saudavel', 0, ?, ?, ?, 'pendente', 1, 'bairro.1', 'determinado')"
);
$fixtures = [
    ['AN-AC07-001', 'OC-AC07-001', 'mordedura', 'ataque', 'arranhao', '2026-12-10T09:00:00-03:00', -26.1770, -50.3930, 'Pessoa Sintetica A', 'TEL-AC07-001', 'CPF-AC07-001'],
    ['AN-AC07-002', 'OC-AC07-002', 'avistamento', 'avistamento', null, '2026-12-11T15:30:00-03:00', -26.1780, -50.3940, 'Pessoa Sintetica B', 'TEL-AC07-002', 'CPF-AC07-002'],
];
foreach ($fixtures as [$animalCode, $protocol, $type, $category, $contact, $date, $latitude, $longitude, $name, $phone, $cpf]) {
    $insertAnimal->execute([$animalCode]);
    $animalId = (int) $db->lastInsertId();
    $insertOccurrence->execute([$protocol, $animalId, $type, $category, $contact, $date, $latitude, $longitude, $name, $phone, $cpf]);
}

$staff = new StaffService($db);
$analytics = new AnalyticsService($db, $staff);
$report = new ReportService($db, $staff);
$filters = ['inicio' => '2026-12-01', 'fim' => '2026-12-31'];
$summary = $analytics->summary($filters);
$failures = [];
$check = static function (bool $condition, string $message) use (&$failures): void {
    if ($condition) {
        echo "ok - $message\n";
        return;
    }
    $failures[] = $message;
    echo "FAIL - $message\n";
};

$check($summary['periodo'] === $filters, 'Analytics keeps the requested GMT-3 period');
$check($summary['geral']['total'] === 2, 'Analytics summary contains both synthetic occurrences');
$check(count($summary['territorial']['celulas']) === 1 && $summary['territorial']['celulas'][0]['bairro_id'] === 'bairro.1' && $summary['territorial']['celulas'][0]['total'] === 2, 'Analytics aggregates both occurrences into one neighborhood cell');
$check($summary['classificacao']['contatos_ataque'][0]['contato'] === 'arranhao', 'Analytics exposes the synthetic attack contact category');
$check(array_column($summary['animais'], 'codigo') === ['AN-AC07-001', 'AN-AC07-002'], 'Analytics exposes both associated animal codes');
$check(array_key_exists('fechadas', $summary['temporal'][0]) && $summary['temporal'][0]['fechadas'] === 0, 'Analytics represents a month without closures as zero');

// Only `resumo` is selected. The stale caller flags are intentionally ignored
// by the selection normalizer; personal identifiers remain opt-in.
$summaryRequest = ReportService::selecao([
    'selecao' => ['resumo'],
    'filtros' => $filters,
    'incluir_mapa' => true,
    'incluir_dados_pessoais' => true,
]);
$summaryPdf = $report->generate($summaryRequest);
$check(str_contains($summaryPdf, '2026-12-01 a 2026-12-31') && str_contains($summaryPdf, 'GMT-3'), 'summary PDF records the selected period and timezone');
$check(str_contains($summaryPdf, 'Total: 2 | Pendentes: 2 | Concluidos: 0'), 'summary PDF records filtered totals');
$check(str_contains($summaryPdf, 'arranhao'), 'summary PDF includes the contact-category breakdown');
$closureText = substr($summaryPdf, (int) strpos($summaryPdf, '(Fechamentos) Tj ET'), 200);
$check(str_contains($closureText, '(0) Tj ET'), 'summary PDF renders an explicit zero for months without closures');
$check(str_contains($summaryPdf, 'AN-AC07-001') && str_contains($summaryPdf, 'AN-AC07-002'), 'summary PDF includes the animal breakdown');
$check(!str_contains($summaryPdf, 'Mapa de calor'), 'unselected map stays out of summary PDF');
$check(!str_contains($summaryPdf, 'Pessoa Sintetica') && !str_contains($summaryPdf, 'TEL-AC07-001') && !str_contains($summaryPdf, 'CPF-AC07-001'), 'unselected personal identifiers stay out of summary PDF');

// The selected map must use the same neighborhood aggregation as the preview,
// so moving points within their unchanged neighborhood must not redraw it.
$mapRequest = ReportService::selecao(['selecao' => ['mapa'], 'filtros' => $filters]);
$mapBefore = $report->generate($mapRequest);
$check(str_contains($mapBefore, 'Mapa de calor - Canoinhas') && str_contains($mapBefore, 'Celulas: 1 | Ocorrencias: 2') && str_contains($mapBefore, ' h f Q'), 'map-only PDF shades one neighborhood aggregate for both occurrences');
$check(!str_contains($mapBefore, 'OC-AC07-') && !str_contains($mapBefore, 'Pessoa Sintetica') && !str_contains($mapBefore, 'TEL-AC07-001') && !str_contains($mapBefore, 'CPF-AC07-001') && !str_contains($mapBefore, 'AN-AC07-'), 'map-only PDF excludes protocols, personal data, and animal codes');
$db->exec('UPDATE ocorrencias SET latitude=-26.1900, longitude=-50.4100 WHERE protocolo=\'OC-AC07-001\'');
$db->exec('UPDATE ocorrencias SET latitude=-26.1910, longitude=-50.4110 WHERE protocolo=\'OC-AC07-002\'');
$mapAfter = $report->generate($mapRequest);
$normalizeGeneratedAt = static fn(string $pdf): string => preg_replace('/Gerado em [0-9-]+ [0-9:]+ GMT-3/', 'Gerado em normalized GMT-3', $pdf) ?? $pdf;
$check($normalizeGeneratedAt($mapBefore) === $normalizeGeneratedAt($mapAfter), 'map-only PDF depends on neighborhood aggregate, not individual coordinates');

if ($failures !== []) {
    fwrite(STDERR, count($failures) . ' AC-07 regression(s) failed: ' . implode('; ', $failures) . "\n");
    exit(1);
}
echo "AC-07 PDF regressions: PASS\n";
