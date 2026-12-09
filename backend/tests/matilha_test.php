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

$staff = new StaffService($db);
$animals = new AnimalService($db, $staff);

$stamp = gmdate('Y-m-d\TH:i:s\Z');
$db->exec("INSERT INTO animais (codigo, mesclado_em) VALUES ('AN-TEST-1', NULL)");
$db->exec("INSERT INTO animais (codigo, mesclado_em) VALUES ('AN-TEST-2', NULL)");
$db->exec("INSERT INTO matilhas (nome,situacao,criado_em,atualizado_em) VALUES ('Test Matilha','ativa','$stamp','$stamp')");
$db->exec("INSERT INTO matilha_membros (matilha_id, animal_id, data_entrada, data_saida) VALUES (1, 1, '$stamp', NULL)");

$result = $animals->matilha(1);

assert(is_array($result), 'Result should be an array');
assert($result['animal_id'] === 1, 'animal_id should be 1');
assert(count($result['matilhas']) === 1, 'Should have exactly one matilha');

$matilha = $result['matilhas'][0];
assert($matilha['id'] === 1, 'matilha id should be 1');
assert($matilha['nome'] === 'Test Matilha', 'matilha nome should match');
assert($matilha['situacao'] === 'ativa', 'matilha situacao should be ativa');
assert($matilha['data_entrada'] !== null, 'data_entrada should not be null');

echo "Test passed successfully.\n";
