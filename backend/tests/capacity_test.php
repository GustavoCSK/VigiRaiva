<?php
declare(strict_types=1);

/**
 * capacity_test.php — Orquestrador do teste de capacidade M5 T17.
 *
 * Uso: php capacity_test.php [backend_root] [PHP_BIN]
 *
 * Fluxo:
 * 1. Setup: DB temporário, migrações, seed fixo (42), 10k ocorrências
 * 2. Concorrência: 10 processos via proc_open sobre o MESMO DB SQLite (WAL + busy_timeout)
 * 3. Agregação: valida saída de cada worker, contagem completa de amostras, p50/p95/p99, erro zero
 * 4. Limpeza: remove DB temporário e CSVs
 *
 * Critérios de aceite QA:
 *   p95 lista/indicadores ≤ 2 s
 *   p95 PDF ≤ 10 s
 *   Taxa de erro = 0%
 *   Reprodutível: rodar 3x dá p95 dentro de ±10%
 */

$TESTS_DIR = __DIR__;
$backendRoot = $argv[1] ?? dirname(__DIR__);
$PHP = $argv[2] ?? getenv('PHP_BIN') ?: PHP_BINARY;
require $backendRoot . '/bootstrap.php';

$tmpDir = sys_get_temp_dir() . '/vigi-cap-' . bin2hex(random_bytes(4));
mkdir($tmpDir, 0770, true);

$dbPath = $tmpDir . '/capacity.sqlite';
$csvDir = $tmpDir . '/csvs';
mkdir($csvDir, 0770, true);

echo "=== M5 T17 — Teste de Capacidade ===\n";
echo "DB: {$dbPath}\n";
echo "Backend: {$backendRoot}\n";
echo "PHP: {$PHP}\n\n";

// --- 1. Setup + Seed ---
$repoRoot = $backendRoot . '/..';
echo "[1/5] Gerando dados sintéticos (10k ocorrências, seed=42)...\n";
$seedOutput = [];
$seedCode = 0;
exec("{$PHP} {$TESTS_DIR}/capacity_seed.php {$dbPath} {$backendRoot} 2>&1", $seedOutput, $seedCode);
if ($seedCode !== 0) {
    fwrite(STDERR, "Falha no seed:\n" . implode("\n", $seedOutput) . "\n");
    exit(1);
}
echo implode("\n", $seedOutput) . "\n";

// Conta total
$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$totalOcc = (int) $db->query('SELECT COUNT(*) FROM ocorrencias')->fetchColumn();
$totalAnimais = (int) $db->query('SELECT COUNT(*) FROM animais')->fetchColumn();
$totalFotos = (int) $db->query('SELECT COUNT(*) FROM fotos')->fetchColumn();
echo "Total ocorrências: {$totalOcc}\n";
echo "Total animais: {$totalAnimais}\n";
echo "Total fotos: {$totalFotos}\n";
$db->exec('PRAGMA wal_checkpoint(TRUNCATE)');
$db = null;

// --- 2. Concorrência: 10 workers sobre o MESMO DB SQLite ---
echo "\n[2/5] Lançando 10 workers concorrentes sobre o mesmo DB SQLite (WAL + busy_timeout)...\n";
$workers = [];
$workerCsvs = [];
$workersCount = 10;
$reqsPerWorker = 20;
$expectedPerScenario = $workersCount * $reqsPerWorker;

for ($w = 0; $w < $workersCount; $w++) {
    $csv = $csvDir . "/worker_{$w}.csv";
    $workerCsvs[] = $csv;
    // Todos os workers compartilham o mesmo DB: exercita contenção de lock SQLite real.
    $cmd = "{$PHP} {$TESTS_DIR}/capacity_worker.php {$dbPath} {$backendRoot} {$reqsPerWorker} {$csv}";
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $process = proc_open($cmd, $descriptors, $pipes);
    if (!is_resource($process)) {
        fwrite(STDERR, "Falha ao lançar worker {$w}\n");
        exit(1);
    }
    $workers[] = [
        'id' => $w,
        'process' => $process,
        'pipes' => $pipes,
        'csv' => $csv,
        'exitCode' => null,
    ];
    echo "Worker {$w} lançado (PID " . proc_get_status($process)['pid'] . ")\n";
}

// Aguarda todos os workers e valida saída de cada um
$allWorkersOk = true;
foreach ($workers as &$worker) {
    $status = proc_get_status($worker['process']);
    while ($status['running']) {
        usleep(100000);
        $status = proc_get_status($worker['process']);
    }
    $stdout = stream_get_contents($worker['pipes'][1]);
    $stderr = stream_get_contents($worker['pipes'][2]);
    fclose($worker['pipes'][0]);
    fclose($worker['pipes'][1]);
    fclose($worker['pipes'][2]);
    $worker['exitCode'] = proc_close($worker['process']);
    echo "Worker {$worker['id']} finalizado (código={$worker['exitCode']}).\n" . trim($stdout) . "\n";
    if (trim($stderr) !== '') {
        fwrite(STDERR, "Worker {$worker['id']} stderr:\n" . trim($stderr) . "\n");
    }
    if ($worker['exitCode'] !== 0) {
        $allWorkersOk = false;
        fwrite(STDERR, "ERRO: worker {$worker['id']} saiu com código {$worker['exitCode']}\n");
    }
}
unset($worker);

if (!$allWorkersOk) {
    fwrite(STDERR, "Um ou mais workers falharam. Abortando agregação.\n");
    exit(1);
}

// --- 3. Agregação ---
echo "\n[3/5] Agregando resultados e calculando p50/p95/p99...\n";
$todosTempos = [];
$todosErros = [];

foreach ($workerCsvs as $csv) {
    if (!is_file($csv)) {
        fwrite(STDERR, "ERRO: CSV do worker não encontrado: {$csv}\n");
        exit(1);
    }
    $rows = array_map(static fn(string $line): array => str_getcsv($line, ',', '"', '\\'), file($csv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
    // Remove header
    array_shift($rows);
    foreach ($rows as $row) {
        if (count($row) < 5) {
            fwrite(STDERR, "ERRO: linha malformada no CSV {$csv}: " . implode(',', $row) . "\n");
            exit(1);
        }
        [$cenario, $reqIndex, $tempoMs, $sucesso, $erro] = $row;
        if ((int) $sucesso === 1) {
            $todosTempos[$cenario][] = (float) $tempoMs;
        } else {
            $todosErros[$cenario][] = $erro;
        }
    }
}

function percentile(array $values, float $p): float
{
    if (count($values) === 0) {
        return 0.0;
    }
    sort($values);
    $rank = ($p / 100) * (count($values) - 1);
    $lower = (int) floor($rank);
    $upper = (int) ceil($rank);
    if ($lower === $upper) {
        return $values[$lower];
    }
    $frac = $rank - $lower;
    return $values[$lower] + $frac * ($values[$upper] - $values[$lower]);
}

$cenariosOrdem = [
    'A_select_vazio',
    'B_select_categoria_ataque',
    'C_select_periodo',
    'D_analytics_serie_12',
    'E_pdf_base',
    'F_pdf_completo',
    'G_pdf_pessoais',
];

$resumo = [];
$todasOk = true;
$amostrasCompletas = true;
$todasErrosZero = true;

foreach ($cenariosOrdem as $cenario) {
    $tempos = $todosTempos[$cenario] ?? [];
    $erros = $todosErros[$cenario] ?? [];
    $totalReqs = count($tempos) + count($erros);
    $erroCount = count($erros);
    // Contagem completa de amostras: cada cenário deve ter workersCount × reqsPerWorker
    $amostraCompleta = $totalReqs === $expectedPerScenario;
    if (!$amostraCompleta) {
        $amostrasCompletas = false;
        fwrite(STDERR, "ERRO: cenário {$cenario} tem {$totalReqs} amostras, esperado {$expectedPerScenario}\n");
    }
    // Erro zero efetivo (não cast inteiro que mascara < 1%)
    $erroZero = $erroCount === 0;
    $todasErrosZero = $todasErrosZero && $erroZero;
    $taxaErro = $totalReqs > 0 ? round(100.0 * $erroCount / $totalReqs, 2) : 100.0;
    $p50 = count($tempos) > 0 ? round(percentile($tempos, 50) / 1000, 3) : 0;
    $p95 = count($tempos) > 0 ? round(percentile($tempos, 95) / 1000, 3) : 0;
    $p99 = count($tempos) > 0 ? round(percentile($tempos, 99) / 1000, 3) : 0;
    $max = count($tempos) > 0 ? round(max($tempos) / 1000, 3) : 0;

    $limite = in_array($cenario, ['E_pdf_base', 'F_pdf_completo', 'G_pdf_pessoais'], true) ? 10 : 2;
    $okLatencia = $amostraCompleta && $erroZero && $p95 <= $limite;
    $okErros = $amostraCompleta && $erroZero;
    if (!$okLatencia) {
        $todasOk = false;
    }

    $resumo[$cenario] = [
        'requisicoes' => $totalReqs,
        'esperadas' => $expectedPerScenario,
        'erros' => $erroCount,
        'taxa_erro_pct' => $taxaErro,
        'p50_s' => $p50,
        'p95_s' => $p95,
        'p99_s' => $p99,
        'max_s' => $max,
        'limite_s' => $limite,
        'amostra_completa' => $amostraCompleta,
        'erro_zero' => $erroZero,
        'ok_latencia' => $okLatencia,
        'ok_erros' => $okErros,
    ];

    echo sprintf(
        "  %-28s reqs=%d/%d erros=%d (%.2f%%) p50=%.3fs p95=%.3fs p99=%.3fs max=%.3fs (limite %.1fs) %s %s\n",
        $cenario,
        $totalReqs,
        $expectedPerScenario,
        $erroCount,
        $taxaErro,
        $p50,
        $p95,
        $p99,
        $max,
        $limite,
        $okErros ? 'ERROS=0' : "ERROS=$erroCount",
        $okLatencia ? 'LATENCIA_OK' : 'LATENCIA_FALHA'
    );
}

echo "\nCritério p95 lista/indicadores ≤ 2s: " . (
    ($resumo['A_select_vazio']['ok_latencia'] && $resumo['B_select_categoria_ataque']['ok_latencia'] &&
     $resumo['C_select_periodo']['ok_latencia'] && $resumo['D_analytics_serie_12']['ok_latencia'])
    ? 'OK' : 'FALHA'
) . "\n";
echo "Critério p95 PDF ≤ 10s: " . (
    ($resumo['E_pdf_base']['ok_latencia'] && $resumo['F_pdf_completo']['ok_latencia'] && $resumo['G_pdf_pessoais']['ok_latencia'])
    ? 'OK' : 'FALHA'
) . "\n";
echo "Critério amostras completas (10 workers × 20 reqs = 200/cenário): " . ($amostrasCompletas ? 'OK' : 'FALHA') . "\n";
echo "Critério taxa de erro = 0% (independente da latência): " . ($todasErrosZero ? 'OK' : 'FALHA') . "\n";
echo "Resultado geral: " . ($todasOk ? 'APROVADO' : 'REPROVADO') . "\n";

// Salva resumo JSON com ambiente e contagens reais para QA/PO
$resumoJson = json_encode([
    'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
    'db_path' => $dbPath,
    'backend_root' => $backendRoot,
    'php_bin' => $PHP,
    'total_ocorrencias' => $totalOcc,
    'total_animais' => $totalAnimais,
    'total_fotos' => $totalFotos,
    'workers' => $workersCount,
    'reqs_por_worker' => $reqsPerWorker,
    'esperado_por_cenario' => $expectedPerScenario,
    'cenarios' => $resumo,
    'geral_ok' => $todasOk,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
$resumoPath = $tmpDir . '/resumo.json';
file_put_contents($resumoPath, $resumoJson);
echo "\nResumo salvo em: {$resumoPath}\n";
echo "CSVs brutos em: {$csvDir}\n";

// --- 4. Limpeza ---
echo "\n[4/4] Limpando arquivos temporários...\n";
foreach ($workerCsvs as $csv) {
    @unlink($csv);
}
@rmdir($csvDir);
@unlink($dbPath);
foreach (['-wal', '-shm'] as $sufixo) {
    @unlink($dbPath . $sufixo);
}
@rmdir($tmpDir);
echo "Limpeza concluída.\n";

echo "\n=== Fim do teste de capacidade ===\n";
exit($todasOk ? 0 : 1);
