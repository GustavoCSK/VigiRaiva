<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Services\{AuthService, ReportService, StaffService};
use VigiRaiva\Support\{ApiError, Migrator};

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
Migrator::run($db, dirname(__DIR__) . '/database/migrations');
$insert = $db->prepare('INSERT INTO usuarios (usuario,senha_hash,permissoes,perfil) VALUES (?,?,?,?)');
$users = [];
foreach ([
    ['manager', '[]', 'gestor'],
    ['agent-stale', '["dados_pessoais_exportar"]', 'agente'],
    ['legacy-granted', '["atendimento","exportacao","dados_pessoais"]', null],
    ['legacy-denied', '["atendimento","dados_pessoais"]', null],
] as [$name, $grants, $role]) {
    $insert->execute([$name, 'synthetic', $grants, $role]);
    $users[$name] = (int) $db->lastInsertId();
}
$staff = new StaffService($db);
$report = new ReportService($db, $staff);
$auth = new AuthService($db);
$checks = 0;
function checkReport(bool $condition, string $name): void {
    global $checks;
    if (!$condition) throw new RuntimeException($name);
    $checks++;
}
function reportDenied(ReportService $report, array $input, ?int $actor, string $name): void {
    try {
        $report->generate($input, $actor);
    } catch (ApiError $error) {
        checkReport($error->status === 403, $name);
        return;
    }
    throw new RuntimeException($name . ': expected 403');
}

$personal = ['selecao' => ['dados_pessoais'], 'filtros' => []];
foreach (['manager' => true, 'agent-stale' => false, 'legacy-granted' => true, 'legacy-denied' => false] as $name => $expected) {
    $_SESSION = ['user_id' => $users[$name], 'csrf' => 'synthetic'];
    $effective = in_array('dados_pessoais_exportar', $auth->session()['usuario']['permissoes'], true);
    checkReport($effective === $expected, "$name HTTP permission");
    checkReport($staff->userCanExportPersonal($users[$name]) === $expected, "$name generator permission");
    if ($expected) {
        checkReport(str_starts_with($report->generate($personal, $users[$name]), '%PDF-1.4'), "$name personal report");
    } else {
        reportDenied($report, $personal, $users[$name], "$name personal denied");
    }
}

reportDenied($report, $personal, null, 'actor-free selected personal denied');
reportDenied($report, ['incluir_dados_pessoais' => true], null, 'actor-free legacy personal denied');
reportDenied($report, ['incluir_dados_pessoais' => true], $users['agent-stale'], 'stale grant legacy personal denied');
checkReport(str_starts_with($report->generate(['selecao' => ['resumo'], 'filtros' => []]), '%PDF-1.4'), 'actor-free nonpersonal allowed');
checkReport(str_starts_with($report->generate(['filtros' => []]), '%PDF-1.4'), 'legacy nonpersonal allowed');
$forged = $report->generate(['selecao' => ['resumo'], 'incluir_dados_pessoais' => true, 'incluir_mapa' => true]);
checkReport(str_starts_with($forged, '%PDF-1.4') && !str_contains($forged, 'Mapa de calor') && !str_contains($forged, 'Dados pessoais'), 'forged content flags ignored');
try {
    ReportService::selecao(['selecao' => ['campos_basicos'], 'campos' => []]);
    throw new RuntimeException('empty selected fields accepted');
} catch (ApiError $error) {
    checkReport($error->status === 422, 'empty selected fields rejected');
}

$db->prepare('UPDATE usuarios SET ativo=0 WHERE id=?')->execute([$users['manager']]);
reportDenied($report, $personal, $users['manager'], 'revoked manager denied');
echo "Report authorization consistency: $checks checks passed\n";
