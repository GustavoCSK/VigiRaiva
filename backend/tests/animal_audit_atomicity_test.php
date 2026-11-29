<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Services\AnimalService;
use VigiRaiva\Services\StaffService;
use VigiRaiva\Support\Migrator;

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
Migrator::run($db, dirname(__DIR__) . '/database/migrations');
$db->prepare('INSERT INTO usuarios (usuario,senha_hash) VALUES (?,?)')->execute(['synthetic', password_hash('synthetic-password-123', PASSWORD_DEFAULT)]);
$db->exec("INSERT INTO animais (codigo) VALUES ('AN-000001')");
$animals = new AnimalService($db, new StaffService($db));
$saved = $animals->patch(1, ['versao' => 1, 'vacinado' => 1], 1);
if ($saved['animal']['vacinado'] != 1 || $saved['animal']['versao'] != 2 || (int) $db->query('SELECT COUNT(*) FROM auditoria')->fetchColumn() !== 1) {
    throw new RuntimeException('Valid edit did not save animal and audit together');
}
$db->exec("CREATE TRIGGER synthetic_audit_failure BEFORE INSERT ON auditoria BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
try {
    $animals->patch(1, ['versao' => 2, 'vacinado' => 0], 1);
    throw new RuntimeException('Audit failure was not raised');
} catch (PDOException $expected) {
    // Synthetic database failure must roll back the animal edit.
}
$after = $animals->detail(1)['animal'];
if ($after['vacinado'] != 1 || $after['versao'] != 2 || (int) $db->query('SELECT COUNT(*) FROM auditoria')->fetchColumn() !== 1) {
    throw new RuntimeException('Animal edit survived failed audit');
}
echo "OK animal audit atomicity\n";
