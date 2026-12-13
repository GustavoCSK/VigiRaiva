<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Services\AlertService;
use VigiRaiva\Services\AuthService;
use VigiRaiva\Services\ContactForwardingService;
use VigiRaiva\Services\OccurrenceService;
use VigiRaiva\Services\ReportService;
use VigiRaiva\Services\StaffService;
use VigiRaiva\Services\StatusService;
use VigiRaiva\Support\ApiError;
use VigiRaiva\Support\Boundary;
use VigiRaiva\Support\Migrator;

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

function user(PDO $db, string $name, ?string $role, array $perms = []): int
{
    $db->prepare('INSERT INTO usuarios (usuario,senha_hash,perfil,permissoes,ativo) VALUES (?,?,?,?,1)')
        ->execute([$name, password_hash('synthetic-password-123', PASSWORD_DEFAULT), $role, json_encode($perms)]);
    return (int) $db->lastInsertId();
}

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
session_start();
Migrator::run($db, dirname(__DIR__) . '/database/migrations');
Migrator::run($db, dirname(__DIR__) . '/database/migrations');
check((int) $db->query('SELECT COUNT(*) FROM migrations')->fetchColumn() === count(glob(dirname(__DIR__) . '/database/migrations/*.sql')), 'all migration files applied once');
check((int) $db->query("SELECT COUNT(*) FROM status WHERE codigo IS NOT NULL")->fetchColumn() === 2, 'system statuses seeded');

$root = sys_get_temp_dir() . '/vigi-m3-' . bin2hex(random_bytes(5));
mkdir($root);
$boundary = new Boundary(dirname(__DIR__) . '/database/boundaries/canoinhas-ciga.geojson');
$data = [
    'tipo' => 'mordedura', 'latitude' => '-26.177', 'longitude' => '-50.393',
    'origem_localizacao' => 'manual', 'porte' => 'medio', 'agressivo' => '0',
    'saude' => 'saudavel', 'em_grupo' => '0', 'nome' => 'Pessoa Sintética',
    'telefone' => '11999999999', 'cpf' => '52998224725',
];

$agent = user($db, 'agente-sintetico', 'agente');
$manager = user($db, 'gestor-sintetico', 'gestor');
$admin = user($db, 'admin-sintetico', 'administrador');
$legacy = user($db, 'legacy-sintetico', null, ['atendimento']);

// T9: status catalog via service.
$catalog = new StatusService($db);
$list = $catalog->list();
check(count($list['items']) === 2, 'catalog lists seeded statuses');
check($list['items'][0]['sistema'] === true, 'seeded statuses are system');
try {
    $catalog->create(['nome' => 'Pendente', 'categoria' => 'aberto']);
    check(false, 'duplicate nome accepted');
} catch (ApiError $error) {
    check($error->status === 409 && $error->errorCode === 'STATUS_NAME_CONFLICT', 'duplicate nome rejected');
}
check($catalog->create(['nome' => 'Triagem', 'categoria' => 'aberto'])['status']['categoria'] === 'aberto', 'new status created open');
$triagem = (int) $db->query("SELECT id FROM status WHERE nome='Triagem'")->fetchColumn();
try {
    $catalog->update($triagem, ['categoria' => 'fechado']);
    check(false, 'category change accepted');
} catch (ApiError $error) {
    check($error->status === 422 && $error->errorCode === 'STATUS_CATEGORY_IMMUTABLE', 'category immutable');
}
$catalog->update($triagem, ['nome' => 'Triado', 'ativo' => false]);
check((int) $db->query("SELECT ativo FROM status WHERE nome='Triado'")->fetchColumn() === 0, 'status deactivated');
try {
    $catalog->update(1, ['ativo' => false]);
    check(false, 'system status deactivated');
} catch (ApiError $error) {
    check($error->status === 409 && $error->errorCode === 'STATUS_SYSTEM', 'system status protected');
}

// T9: occurrence creation seeds status event, transition records author/UTC/categories.
$service = new OccurrenceService($db, $boundary, $root);
$created = $service->create($data, [], 'm3-alert-key-00000001');
check($created['status'] === 201, 'mordedura creates occurrence');
$detail = (new StaffService($db))->detail($created['id'], true);
check($detail['ocorrencia']['status_id'] === null, 'initial status is null until transition');
$alertService = new AlertService($db);
$agentAlerts = $alertService->list($agent, ['situacao' => 'todos']);
check($agentAlerts['total'] === 1 && $agentAlerts['nao_lidos'] === 1, 'alert created for attack and owned by agent');
$managerAlerts = $alertService->list($manager, ['situacao' => 'todos']);
check($managerAlerts['total'] === 1 && $managerAlerts['nao_lidos'] === 1, 'same alert visible to manager recipient');
$alertId = $agentAlerts['items'][0]['id'];
$read = $alertService->setRead($alertId, $agent, ['lido' => true]);
check($read['alerta']['lido'] === true && $read['nao_lidos'] === 0, 'agent marks own alert read');
check($alertService->list($manager, ['situacao' => 'nao_lidos'])['nao_lidos'] === 1, 'manager alert stays unread independently');
$batch = $alertService->batch($manager, ['ids' => [$alertId], 'lido' => false]);
check($batch['nao_lidos'] === 1, 'batch unread works for manager');
try {
    $alertService->setRead(999999, $agent, ['lido' => true]);
    check(false, 'foreign alert readable');
} catch (ApiError $error) {
    check($error->status === 404, 'foreign alert returns 404');
}
try {
    $alertService->setRead($alertId, $agent, ['lido' => 'sim']);
    check(false, 'non-boolean accepted');
} catch (ApiError $error) {
    check($error->status === 422, 'lido must be boolean');
}
// Global first read is independent of per-recipient alerts.
$staff = new StaffService($db);
$staff->read($created['id'], $agent);
check($alertService->list($agent, ['situacao' => 'nao_lidos'])['nao_lidos'] === 0 && $alertService->list($manager, ['situacao' => 'nao_lidos'])['nao_lidos'] === 1, 'global read is independent of per-recipient alerts');

// T9: status transition by status_id with version conflict and history.
$concluido = (int) $db->query("SELECT id FROM status WHERE codigo='concluido'")->fetchColumn();
$moved = $staff->status($created['id'], ['status_id' => $concluido, 'versao' => 1], $agent);
check($moved['ocorrencia']['status_id'] === $concluido && $moved['ocorrencia']['status']['categoria'] === 'fechado', 'occurrence moved to closed');
$events = $moved['historico_status'];
check(count($events) === 1, 'one status event recorded');
check($events[0]['status_novo_nome'] === 'Concluído' && $events[0]['categoria_nova'] === 'fechado' && $events[0]['categoria_anterior'] === null, 'event keeps historical names and categories');
check(str_contains($events[0]['data'], 'T') && str_ends_with($events[0]['data'], '-03:00'), 'event timestamp is GMT-3');
try {
    $staff->status($created['id'], ['status_id' => $concluido, 'versao' => 1], $manager);
    check(false, 'stale version accepted');
} catch (ApiError $error) {
    check($error->status === 409, 'stale version rejected with 409');
}
$noop = $staff->status($created['id'], ['status_id' => $concluido, 'versao' => 2], $agent);
check(count($noop['historico_status']) === 1, 'repeating current status is a no-op');

// T11: forwarding with contact reference only, version conflict, leaks rejected.
$fwd = (new ContactForwardingService($db, $staff))->create($created['id'], [
    'instituicao' => 'Vigilância Sanitária', 'finalidade' => 'Acompanhamento de mordedura', 'versao' => 2,
], $agent, true);
check(array_key_exists('historico_repasses', $fwd) && $fwd['historico_repasses'][0]['contato_referencia'] === 'ocorrencia:' . $created['id'] . ':contato', 'forwarding stores reference, not contact data');
check(!preg_match('~Pessoa Sintética|11999999999|52998224725~', json_encode($fwd['historico_repasses'])), 'no personal data in forwarding history');
$currentVersion = (int) $fwd['ocorrencia']['versao'];
try {
    (new ContactForwardingService($db, $staff))->create($created['id'], ['instituicao' => 'X', 'finalidade' => 'Y', 'versao' => $currentVersion - 1], $agent, true);
    check(false, 'stale forwarding version accepted');
} catch (ApiError $error) {
    check($error->status === 409, 'stale forwarding version rejected');
}
try {
    (new ContactForwardingService($db, $staff))->create($created['id'], ['instituicao' => 'Pessoa Sintética ligou', 'finalidade' => 'Y', 'versao' => $currentVersion], $agent, true);
    check(false, 'name in free text accepted');
} catch (ApiError $error) {
    check($error->status === 422, 'personal data in institution rejected');
}
// Sighting without contact cannot be forwarded.
$sighting = $service->create(['tipo' => 'avistamento', 'latitude' => '-26.177', 'longitude' => '-50.393', 'origem_localizacao' => 'manual', 'porte' => 'pequeno', 'agressivo' => '0', 'saude' => 'saudavel', 'em_grupo' => '0'], [], 'm3-sighting-key-00000002');
try {
    (new ContactForwardingService($db, $staff))->create($sighting['id'], ['instituicao' => 'X', 'finalidade' => 'Y', 'versao' => 1], $agent, true);
    check(false, 'forwarding without contact accepted');
} catch (ApiError $error) {
    check($error->status === 422, 'forwarding without contact rejected');
}

// Reopening reads the prior catalog status and retains both transition events.
$auth = new AuthService($db);
$_SESSION['user_id'] = $legacy;
$legacySession = $auth->session();
check(!in_array('contato_consultar', $legacySession['usuario']['permissoes'], true), 'legacy attendance-only session lacks contact permission');
check($staff->detail($created['id'])['historico_repasses'] === [], 'restricted detail hides forwarding history');
check(count($staff->detail($created['id'], true)['historico_repasses']) === 1, 'authorized detail retains forwarding history');
$pendente = (int) $db->query("SELECT id FROM status WHERE codigo='pendente'")->fetchColumn();
$reopened = $staff->status($created['id'], ['status_id' => $pendente, 'versao' => $currentVersion], $legacy, false);
check($reopened['ocorrencia']['status']['categoria'] === 'aberto', 'closed occurrence reopened');
check($reopened['historico_repasses'] === [], 'restricted mutation response hides forwarding history');
check(count($staff->detail($created['id'], true)['historico_repasses']) === 1, 'authorized history remains after reclassification');
check(count($reopened['historico_status']) === 2
    && $reopened['historico_status'][0]['categoria_nova'] === 'fechado'
    && $reopened['historico_status'][1]['categoria_anterior'] === 'fechado'
    && $reopened['historico_status'][1]['categoria_nova'] === 'aberto', 'reopening retains prior close history');

// T11: export authorship and privacy.
$report = new ReportService($db, $staff, $root);
$pdf = $report->generate(['incluir_dados_pessoais' => true, 'filtros' => ['protocolo' => $created['protocolo']]], $manager);
check(str_contains($pdf, '11999999999') && str_contains($pdf, '52998224725') && str_contains($pdf, 'Pessoa Sint') && str_starts_with($pdf, '%PDF-1.4'), 'explicit personal export includes contact');
$audit = $db->query("SELECT autor_id,incluir_dados_pessoais,total_ocorrencias,data,filtros_sha256 FROM exportacoes WHERE autor_id=$manager")->fetchAll(PDO::FETCH_ASSOC);
check(count($audit) === 1 && (int) $audit[0]['incluir_dados_pessoais'] === 1 && (int) $audit[0]['total_ocorrencias'] === 1 && str_ends_with((string) $audit[0]['data'], '-03:00') && strlen((string) $audit[0]['filtros_sha256']) === 64, 'export audited with author, GMT-3 time, count and personal flag');
$plain = $report->generate(['campos' => ['protocolo'], 'filtros' => []], $agent);
check(!str_contains($plain, 'Pessoa Sintética'), 'default export omits personal data');
$rows = $db->query("SELECT COUNT(*) FROM exportacoes WHERE autor_id=$agent AND incluir_dados_pessoais=1")->fetchColumn();
check((int) $rows === 0 && !str_contains($plain, '52998224725') && !str_contains($plain, 'Pessoa Sint'), 'agent export not audited as personal and omits contact');

// M1/M2 integrity: legacy permissions unchanged and authentication unaffected.
$_SESSION['user_id'] = $legacy;
$session = $auth->session();
check($session['usuario']['perfil'] === null && $session['usuario']['permissoes'] === ['atendimento'], 'legacy permissions preserved exactly');
check(!in_array('dados_pessoais_exportar', $session['usuario']['permissoes'], true), 'legacy export not elevated');

@unlink($root . '/storage/uploads/ocorrencias/001-1.webp');
@rmdir($root . '/storage/uploads/ocorrencias');
@rmdir($root . '/storage/uploads');
@rmdir($root . '/storage');
echo "OK $checks checks\n";
