<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Services\AnalyticsService;
use VigiRaiva\Services\StaffService;

$checks = 0;
function check(bool $condition, string $name): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException('FAILED: ' . $name);
    }
    $checks++;
    echo "ok - $name\n";
}

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
VigiRaiva\Support\Migrator::run($db, dirname(__DIR__) . '/database/migrations');

// Usuário sintético para auditoria/autor
$db->prepare('INSERT INTO usuarios (usuario,senha_hash) VALUES (?,?)')
    ->execute(['m5-synthetic', password_hash('synthetic-password-123', PASSWORD_DEFAULT)]);

$statusPendente = (int) $db->query("SELECT id FROM status WHERE codigo='pendente'")->fetchColumn();
$statusConcluido = (int) $db->query("SELECT id FROM status WHERE codigo='concluido'")->fetchColumn();

function animal($db, string $codigo): int
{
    $db->prepare("INSERT INTO animais (codigo,situacao,versao) VALUES (?, 'provisorio', 1)")
        ->execute([$codigo]);
    return (int) $db->lastInsertId();
}

function ocorrencia($db, int $animalId, string $protocolo, string $categoria, string $enviadaEm, string $andamento = 'pendente'): int
{
    $db->prepare(
        "INSERT INTO ocorrencias (protocolo,animal_id,tipo,categoria,contato,enviada_em,latitude,longitude,origem_localizacao,porte,agressivo,saude,em_grupo,andamento,versao)
         VALUES (?,?, 'avistamento', ?, NULL, ?, -26.177, -50.393, 'manual', 'medio', 0, 'saudavel', 0, ?, 1)"
    )->execute([$protocolo, $animalId, $categoria, $enviadaEm, $andamento]);
    return (int) $db->lastInsertId();
}

function fechamento($db, int $ocorrenciaId, string $data): void
{
    global $statusPendente, $statusConcluido;
    $db->prepare(
        "INSERT INTO status_eventos (ocorrencia_id,andamento_id,autor_id,data,status_anterior_id,status_novo_id,status_anterior_nome,status_novo_nome,categoria_anterior,categoria_nova,descricao)
         VALUES (?, NULL, 1, ?, ?, ?, 'Pendente', 'Concluído', 'aberto', 'fechado', NULL)"
    )->execute([$ocorrenciaId, $data, $statusPendente, $statusConcluido]);
}

// --- Cria animais ---
$a1 = animal($db, 'AN-M5-01');
$a2 = animal($db, 'AN-M5-02');
$a3 = animal($db, 'AN-M5-03');
$a4 = animal($db, 'AN-M5-04');
$a5 = animal($db, 'AN-M5-05');

// --- Cria ocorrencias (enviada_em em UTC) ---
// Novembro (civil America/Sao_Paulo)
$o1 = ocorrencia($db, $a1, 'OC-M5-01', 'ataque', '2026-11-15 12:00:00');     // 09:00 SP -> Nov
$o2 = ocorrencia($db, $a2, 'OC-M5-02', 'avistamento', '2026-11-30 23:00:00'); // 20:00 SP -> Nov
// Fronteira UTC/local: 2026-12-01 02:00 UTC = 2026-11-30 23:00 SP -> Nov
$o3 = ocorrencia($db, $a3, 'OC-M5-03', 'ataque', '2026-12-01 02:00:00');
// Dezembro (civil SP)
// Fronteira: 2026-12-02 03:00 UTC = 2026-12-02 00:00 SP -> Dez (clara, sem ambiguidade)
$o4 = ocorrencia($db, $a4, 'OC-M5-04', 'avistamento', '2026-12-02 03:00:00');
$o5 = ocorrencia($db, $a5, 'OC-M5-05', 'ataque', '2026-12-15 12:00:00'); // 09:00 SP -> Dez

// --- Fechamentos (transicao para concluido) ---
fechamento($db, $o1, '2026-12-05 10:00:00'); // Dez
fechamento($db, $o3, '2026-12-05 11:00:00'); // Dez (mesmo mes)
// Reabertura e fechamento novamente do mesmo protocolo no mesmo mes (dedup)
fechamento($db, $o3, '2026-12-10 12:00:00'); // Dez (mesmo protocolo, mesma mes -> conta 1)
fechamento($db, $o5, '2026-12-20 10:00:00'); // Dez

$analytics = new AnalyticsService($db, new StaffService($db));
$serie = $analytics->indicators(null, '12');

check(is_array($serie['serie']), 'serie e um array');
check(count($serie['serie']) === 12, 'serie tem 12 meses');
check($serie['total_meses'] === 12, 'total_meses é 12');

$porMes = [];
foreach ($serie['serie'] as $item) {
    $porMes[$item['mes']] = $item;
}

// Novembro: 3 registradas (o1, o2, o3 pela fronteira), 2 ataques (o1, o3), 1 avistamento (o2), 0 fechadas
check($porMes['2026-11']['registradas'] === 3, 'Nov: 3 registradas (inclui fronteira 02:00 UTC)');
check($porMes['2026-11']['ataques'] === 2, 'Nov: 2 ataques');
check($porMes['2026-11']['avistamentos'] === 1, 'Nov: 1 avistamento');
check($porMes['2026-11']['fechadas'] === 0, 'Nov: 0 fechadas');

// Dezembro: 2 registradas (o4 pela fronteira, o5), 1 ataque (o5), 1 avistamento (o4), 2 fechadas (o1, o3 com dedup)
// Dezembro: 2 registradas (o4 pela fronteira, o5), 1 ataque (o5), 1 avistamento (o4), 3 fechadas (o1, o3 dedupado, o5)
check($porMes['2026-12']['registradas'] === 2, 'Dez: 2 registradas (inclui fronteira 03:00 UTC)');
check($porMes['2026-12']['ataques'] === 1, 'Dez: 1 ataque');
check($porMes['2026-12']['avistamentos'] === 1, 'Dez: 1 avistamento');
check($porMes['2026-12']['fechadas'] === 3, 'Dez: 3 fechadas (o1, o3 dedupado, o5 = 3 protocolos distintos)');

// Reconciliacao: total de fechadas na serie = protocolos distintos fechados
$totalFechadas = array_sum(array_column($serie['serie'], 'fechadas'));
$totalProtocolosFechados = (int) $db->query("SELECT COUNT(DISTINCT o.protocolo) FROM status_eventos se JOIN ocorrencias o ON o.id=se.ocorrencia_id WHERE se.categoria_nova='fechado'")->fetchColumn();
check($totalFechadas === $totalProtocolosFechados, 'fechadas na serie reconciliam com protocolos fechados (' . $totalFechadas . ' = ' . $totalProtocolosFechados . ')');

// Reconciliacao: total de registradas na serie = total de ocorrencias
$totalRegistradas = array_sum(array_column($serie['serie'], 'registradas'));
$totalOcorrencias = (int) $db->query('SELECT COUNT(*) FROM ocorrencias')->fetchColumn();
check($totalRegistradas === $totalOcorrencias, 'registradas na serie reconciliam com total de ocorrencias (' . $totalRegistradas . ' = ' . $totalOcorrencias . ')');

// Serie ordenada (mais recente primeiro)
$meses = array_column($serie['serie'], 'mes');
$ordenado = true;
for ($i = 1; $i < count($meses); $i++) {
    if ($meses[$i] >= $meses[$i - 1]) {
        $ordenado = false;
        break;
    }
}
check($ordenado, 'serie ordenada do mais recente para o mais antigo');

// Compatibilidade: mes unico ainda funciona
$unico = $analytics->indicators('2026-11');
check($unico['mes'] === '2026-11', 'mes unico retorna mes correto');
check($unico['total'] === 3, 'mes unico: total de 3 em Novembro');

echo "OK $checks checks\n";
