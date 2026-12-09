<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Support\PasswordPolicy;

$role = null;
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--perfil=')) {
        if ($role !== null) {
            fwrite(STDERR, "Informe apenas um perfil\n");
            exit(1);
        }
        $role = substr($arg, strlen('--perfil='));
        if (!in_array($role, ['agente', 'gestor', 'administrador'], true)) {
            fwrite(STDERR, "Perfil inválido\n");
            exit(1);
        }
    } elseif ($arg !== '--password-stdin') {
        fwrite(STDERR, "Opção inválida\n");
        exit(1);
    }
}
if ($role === null) {
    fwrite(STDERR, "Informe --perfil=agente, gestor ou administrador\n");
    exit(1);
}
fwrite(STDOUT, "Usuário: ");
$username = trim((string) fgets(STDIN));
if (!preg_match('/^[A-Za-z0-9._-]{3,64}$/', $username)) {
    fwrite(STDERR, "Usuário inválido\n");
    exit(1);
}
fwrite(STDOUT, "Senha (entrada oculta): ");
$passwordStdin = in_array('--password-stdin', $argv, true);
if ($passwordStdin) {
    $password = rtrim((string) fgets(STDIN), "\r\n");
} elseif (!stream_isatty(STDIN)) {
    fwrite(STDERR, "Execute em um terminal interativo ou use --password-stdin em automação segura\n");
    exit(1);
} elseif (PHP_OS_FAMILY === 'Windows') {
    $password = rtrim((string) shell_exec('powershell -NoProfile -Command "$s=Read-Host -AsSecureString; $p=[Runtime.InteropServices.Marshal]::SecureStringToBSTR($s); try {[Runtime.InteropServices.Marshal]::PtrToStringBSTR($p)} finally {[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($p)}"'));
} else {
    shell_exec('stty -echo');
    $password = rtrim((string) fgets(STDIN), "\r\n");
    shell_exec('stty echo');
    fwrite(STDOUT, "\n");
}
if (!PasswordPolicy::isAcceptable($password)) {
    fwrite(STDERR, "Senha deve ter entre 12 e 72 bytes\n");
    exit(1);
}
$db = database();
VigiRaiva\Support\Migrator::run($db, dirname(__DIR__) . '/database/migrations');
$stmt = $db->prepare('INSERT INTO usuarios (usuario,senha_hash,perfil) VALUES (?,?,?)');
$stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role]);
fwrite(STDOUT, "Usuário criado\n");
