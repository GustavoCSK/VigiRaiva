<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Services\SelectionService;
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

$db->prepare('INSERT INTO usuarios (usuario,senha_hash) VALUES (?,?)')
    ->execute(['m5-sel', password_hash('synthetic-password-123', PASSWORD_DEFAULT)]);

$statusPendente = (int) $db->query("SELECT id FROM status WHERE codigo='pendente'")->fetchColumn();

function animal($db, string $codigo): int
{
    $db->prepare("INSERT INTO animais (codigo,situacao,versao) VALUES (?, 'provisorio', 1)")
        ->execute([$codigo]);
    return (int) $db->lastInsertId();
}

function occ($db, int $animalId, string $protocolo, string $categoria, string $enviadaEm): int
{
    $db->prepare(
        "INSERT INTO ocorrencias (protocolo,animal_id,tipo,categoria,contato,enviada_em,latitude,longitude,origem_localizacao,porte,agressivo,saude,em_grupo,andamento,versao)
         VALUES (?,?, 'avistamento', ?, NULL, ?, -26.177, -50.393, 'manual', 'medio', 0, 'saudavel', 0, 'pendente', 1)"
    )->execute([$protocolo, $animalId, $categoria, $enviadaEm]);
    return (int) $db->lastInsertId();
}

$a1 = animal($db, 'AN-SEL-01');
$a2 = animal($db, 'AN-SEL-02');
$a3 = animal($db, 'AN-SEL-03');

$o1 = occ($db, $a1, 'OC-SEL-01', 'ataque', '2026-11-10 12:00:00');
$o2 = occ($db, $a2, 'OC-SEL-02', 'avistamento', '2026-11-15 12:00:00');
$o3 = occ($db, $a3, 'OC-SEL-03', 'ataque', '2026-12-01 12:00:00');

// Sem filtros: retorna todos
$sel = new SelectionService($db, new StaffService($db));
$all = $sel->select([]);
check(count($all['items']) === 3, 'sem filtros retorna 3 ocorrencias');
check($all['total'] === 3, 'total sem filtros e 3');

// Filtro por categoria
$ataques = $sel->select(['categoria' => 'ataque']);
check(count($ataques['items']) === 2, 'filtro categoria ataque retorna 2');

// Filtro por codigo do animal
$cod = $sel->select(['animal' => 'AN-SEL-01']);
check(count($cod['items']) === 1, 'filtro animal codigo retorna 1');

// Filtro por periodo (abrange Novembro; pode incluir o3 de 1/12 dependendo do fuso)
$nov = $sel->select(['inicio' => '2026-11-01', 'fim' => '2026-11-30']);
$novIds = array_column($nov['items'], 'protocolo');
check(in_array('OC-SEL-01', $novIds, true) && in_array('OC-SEL-02', $novIds, true), 'filtro periodo inclui as 2 ocorrencias de Novembro');

// Filtro por foto (nenhuma tem foto)
$semFoto = $sel->select(['foto' => '0']);
check(count($semFoto['items']) === 3, 'filtro foto=0 retorna 3 (sem fotos)');

// Dados pessoais removidos por default
check(!isset($all['items'][0]['nome']), 'dados pessoais removidos por default');
check(!isset($all['items'][0]['telefone']), 'telefone removido por default');
check(!isset($all['items'][0]['cpf']), 'cpf removido por default');

// Paginação
$pag1 = $sel->select(['pagina' => 1, 'limite' => 2]);
check(count($pag1['items']) === 2, 'pagina 1 limita a 2');
check($pag1['total'] === 3, 'total na paginaçao e 3');

echo "OK $checks checks\n";
