<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Services\OccurrenceService;
use VigiRaiva\Services\StaffService;
use VigiRaiva\Support\Boundary;
use VigiRaiva\Support\Migrator;

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
Migrator::run($db, dirname(__DIR__) . '/database/migrations');
$db->prepare('INSERT INTO usuarios (usuario,senha_hash,permissoes) VALUES (?,?,?)')
    ->execute(['restricted', password_hash('synthetic-password-123', PASSWORD_DEFAULT), '["atendimento"]']);
$db->prepare('INSERT INTO usuarios (usuario,senha_hash,permissoes) VALUES (?,?,?)')
    ->execute(['authorized', password_hash('synthetic-password-123', PASSWORD_DEFAULT), '["atendimento","dados_pessoais"]']);

$service = new OccurrenceService($db, new Boundary(dirname(__DIR__) . '/database/boundaries/canoinhas-ibge-2024.geojson'), dirname(__DIR__));
$data = [
    'tipo' => 'mordedura', 'latitude' => '-26.177', 'longitude' => '-50.393',
    'origem_localizacao' => 'manual', 'porte' => 'medio', 'agressivo' => '0',
    'saude' => 'saudavel', 'em_grupo' => '0', 'nome' => 'Pessoa Sintética',
    'telefone' => '11999999999', 'cpf' => '52998224725',
];
$created = $service->create($data, [], 'synthetic-privacy-key-123456');
$staff = new StaffService($db);
$id = $created['id'];

$restrictedPatch = $staff->patch($id, ['versao' => 1, 'categoria' => 'ataque', 'contato' => 'mordedura', 'lesoes' => []], 1, false);
$restrictedProgress = $staff->progress($id, ['versao' => 2, 'andamento' => 'concluido', 'descricao' => ''], 1, false);
$authorizedPatch = $staff->patch($id, ['versao' => 3, 'categoria' => 'ataque', 'contato' => 'mordedura', 'lesoes' => []], 2, true);
$authorizedProgress = $staff->progress($id, ['versao' => 4, 'andamento' => 'pendente', 'descricao' => ''], 2, true);

foreach ([$restrictedPatch, $restrictedProgress] as $response) {
    foreach (['nome', 'telefone', 'cpf'] as $field) {
        if (array_key_exists($field, $response['ocorrencia'])) {
            throw new RuntimeException('Personal field leaked: ' . $field);
        }
    }
    if (!isset($response['ocorrencia']['protocolo'])) {
        throw new RuntimeException('Attendance response lost protocol');
    }
}
foreach ([$authorizedPatch, $authorizedProgress] as $response) {
    if ($response['ocorrencia']['nome'] !== 'Pessoa Sintética' || $response['ocorrencia']['telefone'] !== '11999999999' || $response['ocorrencia']['cpf'] !== '52998224725') {
        throw new RuntimeException('Authorized response lost personal fields');
    }
}
if ($staff->detail($id, false)['ocorrencia']['protocolo'] !== $created['protocolo']) {
    throw new RuntimeException('Restricted detail lost attendance fields');
}
echo "OK personal response permissions\n";
