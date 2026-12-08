<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Support\Migrator;
use VigiRaiva\Services\AuthService;

$migrationDirectory = dirname(__DIR__) . '/database/migrations';
$legacyFixture = __DIR__ . '/fixtures/schema004_legacy_users.sql';
$requiredMigrations = [
    '001_initial.sql',
    '002_ciga_territory.sql',
    '003_bairro_state.sql',
    '004_rate_limits.sql',
];

function migrationCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function newMemoryDatabase(): PDO
{
    $db = new PDO('sqlite::memory:');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('PRAGMA foreign_keys = ON');
    return $db;
}

function schemaSnapshot(PDO $db): array
{
    $objects = $db->query("SELECT type, name, sql FROM sqlite_master WHERE name NOT LIKE 'sqlite_%' ORDER BY type, name")
        ->fetchAll(PDO::FETCH_ASSOC);
    $columns = [];
    foreach ($db->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name") as $table) {
        $name = str_replace("'", "''", $table['name']);
        $columns[$table['name']] = $db->query("PRAGMA table_info('$name')")->fetchAll(PDO::FETCH_ASSOC);
    }
    return [$objects, $columns];
}

function migrationNames(PDO $db): array
{
    return $db->query('SELECT name FROM migrations ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
}

function legacyUsers(PDO $db): array
{
    return $db->query('SELECT usuario, permissoes, perfil FROM usuarios ORDER BY usuario')->fetchAll(PDO::FETCH_ASSOC);
}

$clean = newMemoryDatabase();
Migrator::run($clean, $migrationDirectory);

$upgrade = newMemoryDatabase();
$upgrade->exec('CREATE TABLE migrations (name TEXT PRIMARY KEY, applied_at TEXT NOT NULL)');
foreach ($requiredMigrations as $name) {
    $upgrade->exec(file_get_contents($migrationDirectory . '/' . $name));
    $stmt = $upgrade->prepare('INSERT INTO migrations (name, applied_at) VALUES (?, ?)');
    $stmt->execute([$name, '2026-12-08T00:00:00Z']);
}
$upgrade->exec(file_get_contents($legacyFixture));
$before = $upgrade->query('SELECT usuario, permissoes FROM usuarios ORDER BY usuario')->fetchAll(PDO::FETCH_ASSOC);

Migrator::run($upgrade, $migrationDirectory);

migrationCheck(schemaSnapshot($clean) === schemaSnapshot($upgrade), 'Clean install and schema004 upgrade did not converge');
migrationCheck(migrationNames($clean) === migrationNames($upgrade), 'Clean install and schema004 upgrade recorded different migrations');
migrationCheck(count(migrationNames($upgrade)) > count($requiredMigrations), 'No migration newer than schema004 was applied');

$after = legacyUsers($upgrade);
migrationCheck(count($after) === count($before), 'Upgrade changed the number of legacy users');
foreach ($after as $index => $user) {
    migrationCheck($user['permissoes'] === $before[$index]['permissoes'], 'Upgrade changed legacy permission data for ' . $user['usuario']);
    migrationCheck($user['perfil'] === null, 'Legacy user was assigned a new profile: ' . $user['usuario']);
}

$expectedPermissions = [
    'legacy-full' => ['atendimento', 'unificacao', 'exportacao', 'dados_pessoais', 'contato_consultar', 'dados_pessoais_exportar', 'unificacao_corrigir'],
    'legacy-attendance' => ['atendimento'],
    'legacy-contact-only' => ['atendimento', 'dados_pessoais', 'contato_consultar'],
    'legacy-export-only' => ['atendimento', 'exportacao'],
    'legacy-unknown' => ['atendimento'],
    'legacy-malformed' => [],
    'legacy-scalar' => [],
    'legacy-object' => [],
];
$auth = new AuthService($upgrade);
foreach ($expectedPermissions as $username => $permissions) {
    $stmt = $upgrade->prepare('SELECT id FROM usuarios WHERE usuario = ?');
    $stmt->execute([$username]);
    $_SESSION = ['user_id' => (int) $stmt->fetchColumn(), 'csrf' => 'synthetic'];
    $actual = $auth->session()['usuario']['permissoes'];
    sort($actual);
    sort($permissions);
    migrationCheck($actual === $permissions, 'Legacy permission mapping was elevated or malformed for ' . $username);
    migrationCheck(!in_array('usuarios_administrar', $actual, true), 'Legacy user received administrator access: ' . $username);
}
$_SESSION = [];

$upgrade->beginTransaction();
try {
    $upgrade->prepare('INSERT INTO usuarios (usuario, senha_hash, perfil) VALUES (?, ?, ?)')
        ->execute(['invalid-profile', 'synthetic-not-a-password-hash', 'root']);
    $upgrade->rollBack();
    throw new RuntimeException('Migration accepted an unsupported profile');
} catch (PDOException) {
    if ($upgrade->inTransaction()) {
        $upgrade->rollBack();
    }
}

$migrationCount = count(migrationNames($upgrade));
Migrator::run($upgrade, $migrationDirectory);
migrationCheck(count(migrationNames($upgrade)) === $migrationCount, 'Rerunning migrations changed the migration ledger');
migrationCheck(legacyUsers($upgrade) === $after, 'Rerunning migrations changed legacy users or profiles');

echo "OK clean install, schema004 upgrade, legacy fixtures, and migration idempotency\n";
