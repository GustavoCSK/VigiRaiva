<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Services\AuthService;
use VigiRaiva\Support\ApiError;
use VigiRaiva\Support\Migrator;

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
Migrator::run($db, dirname(__DIR__) . '/database/migrations');
$insert = $db->prepare('INSERT INTO usuarios (usuario, senha_hash, permissoes, perfil) VALUES (?, ?, ?, ?)');
$cases = [
    ['agent', '[]', 'agente', true, false, false],
    ['manager', '[]', 'gestor', true, true, true],
    ['admin', '[]', 'administrador', true, true, true],
    ['legacy-contact', '["atendimento","dados_pessoais"]', null, true, false, false],
    ['legacy-export', '["atendimento","exportacao","dados_pessoais"]', null, true, true, false],
    ['malformed', '{bad', null, false, false, false],
    ['unknown', '["administrador","contato_consultar"]', null, false, false, false],
    ['nested', '[[],"atendimento"]', null, false, false, false],
    ['numeric-object', '{"0":"dados_pessoais","1":"exportacao"}', null, false, false, false],
];
foreach ($cases as [$name, $permissions, $role, $contact, $export, $correction]) {
    $insert->execute([$name, 'synthetic', $permissions, $role]);
    $_SESSION = ['user_id' => (int) $db->lastInsertId(), 'csrf' => 'synthetic'];
    $auth = new AuthService($db);
    $session = $auth->session();
    if ($session['usuario']['perfil'] !== $role || !is_array($session['usuario']['permissoes'])) {
        throw new RuntimeException("Invalid session for $name");
    }
    foreach (['contato_consultar' => $contact, 'dados_pessoais_exportar' => $export, 'unificacao_corrigir' => $correction] as $permission => $allowed) {
        try {
            $auth->requirePermission($permission);
            $actual = true;
        } catch (ApiError $error) {
            if ($error->status !== 403) { throw $error; }
            $actual = false;
        }
        if ($actual !== $allowed) { throw new RuntimeException("Unexpected $permission for $name"); }
    }
}
$db->prepare('UPDATE usuarios SET perfil=?, ativo=1 WHERE usuario=?')->execute(['gestor', 'agent']);
$id = $db->query("SELECT id FROM usuarios WHERE usuario='agent'")->fetchColumn();
$_SESSION = ['user_id' => (int) $id, 'csrf' => 'synthetic'];
$auth = new AuthService($db);
$auth->requirePermission('dados_pessoais_exportar');
$db->prepare('UPDATE usuarios SET perfil=? WHERE id=?')->execute(['agente', $id]);
try {
    $auth->requirePermission('dados_pessoais_exportar');
    throw new RuntimeException('Role change did not affect the existing session');
} catch (ApiError $error) {
    if ($error->status !== 403) { throw $error; }
}
$db->prepare('UPDATE usuarios SET ativo=0 WHERE id=?')->execute([$id]);
try {
    $auth->session();
    throw new RuntimeException('Disabled account remained authenticated');
} catch (ApiError $error) {
    if ($error->status !== 401) { throw $error; }
}
echo "Role permission tests passed\n";
