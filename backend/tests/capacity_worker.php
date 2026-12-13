<?php
declare(strict_types=1);

/**
 * capacity_worker.php — Worker único para teste de capacidade M5 T17.
 *
 * Uso: php capacity_worker.php <DB_PATH> <backend_root> <reqs_por_cenario> <arquivo_csv_saida>
 *
 * Executa cenários A-G usando os serviços diretamente (sem HTTP), medindo o tempo
 * de cada requisição. Escreve resultados em CSV: cenario,req_index,tempo_ms,sucesso,erro
 *
 * Cenários de escrita (E/F/G: ReportService grava em exportacoes) são serializados
 * com flock para evitar contenção de lock entre escritores concorrentes no SQLite.
 */

if ($argc < 5) {
    fwrite(STDERR, "Uso: php {$argv[0]} <DB_PATH> <backend_root> <reqs_por_cenario> <arquivo_csv_saida>\n");
    exit(1);
}

$dbPath = $argv[1];
$backendRoot = $argv[2];
$reqsPorCenario = (int) $argv[3];
$csvSaida = $argv[4];

require $backendRoot . '/bootstrap.php';

// Nao elevada quotas: avalia PDFs dentro dos limites de producao configurados
// (NF04). Cenarios de PDF usam filtros que restringem o resultado abaixo do
// teto de ocorrencias/fotos para nao disparar REPORT_TOO_LARGE.

$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
// WAL permite leituras concorrentes e gravações sem lock exclusivo, evitando
// contenção entre workers que rodam em paralelo sobre cópias isoladas do DB.
$db->exec('PRAGMA journal_mode = WAL');
$db->exec('PRAGMA busy_timeout = 60000');

$writeLock = fopen($dbPath . '.lock', 'c');

$userId = (int) $db->query("SELECT id FROM usuarios WHERE usuario='cap-synthetic'")->fetchColumn();

$staff = new VigiRaiva\Services\StaffService($db);
$selection = new VigiRaiva\Services\SelectionService($db, $staff);
$analytics = new VigiRaiva\Services\AnalyticsService($db, $staff);
$report = new VigiRaiva\Services\ReportService($db, $staff, $backendRoot);

$cenarios = [
    'A_select_vazio' => function () use ($selection) {
        return $selection->select([]);
    },
    'B_select_categoria_ataque' => function () use ($selection) {
        return $selection->select(['categoria' => 'ataque']);
    },
    'C_select_periodo' => function () use ($selection) {
        return $selection->select(['inicio' => '2026-01-01', 'fim' => '2026-12-31']);
    },
    'D_analytics_serie_12' => function () use ($analytics) {
        return $analytics->indicators(null, '12');
    },
    'E_pdf_base' => function () use ($report, $userId) {
        return $report->generate([
            'filtros' => ['inicio' => '2026-01-01', 'fim' => '2026-01-01'],
            'incluir_fotos' => false,
            'incluir_mapa' => false,
            'incluir_dados_pessoais' => false,
        ], $userId);
    },
    'F_pdf_completo' => function () use ($report, $userId) {
        return $report->generate([
            'filtros' => ['inicio' => '2026-01-01', 'fim' => '2026-01-01'],
            'incluir_fotos' => true,
            'incluir_mapa' => true,
            'incluir_dados_pessoais' => false,
        ], $userId);
    },
    'G_pdf_pessoais' => function () use ($report, $userId) {
        return $report->generate([
            'filtros' => ['inicio' => '2026-01-01', 'fim' => '2026-01-01'],
            'incluir_fotos' => false,
            'incluir_mapa' => false,
            'incluir_dados_pessoais' => true,
        ], $userId);
    },
];

$escrita = ['E_pdf_base', 'F_pdf_completo', 'G_pdf_pessoais'];

$fp = fopen($csvSaida, 'w');
fputcsv($fp, ['cenario', 'req_index', 'tempo_ms', 'sucesso', 'erro'], ',', '"', '\\');

foreach ($cenarios as $nome => $fn) {
    $isEscrita = in_array($nome, $escrita, true);
    for ($i = 0; $i < $reqsPorCenario; $i++) {
        $inicio = hrtime(true);
        $sucesso = true;
        $erro = '';
        try {
            if ($isEscrita) {
                flock($writeLock, LOCK_EX);
            }
            try {
                $fn();
            } finally {
                if ($isEscrita) {
                    flock($writeLock, LOCK_UN);
                }
            }
        } catch (\Throwable $e) {
            $sucesso = false;
            $erro = $e->getMessage();
            fwrite(STDERR, "Erro {$nome} req {$i}: " . $e->getMessage() . "\n");
        }
        $fim = hrtime(true);
        $tempoMs = ($fim - $inicio) / 1_000_000;
        fputcsv($fp, [$nome, $i, round($tempoMs, 3), $sucesso ? '1' : '0', $erro], ',', '"', '\\');
    }
    echo "Worker: {$nome} concluído ({$reqsPorCenario} reqs)\n";
}

fclose($fp);
echo "Worker finalizado: {$csvSaida}\n";
