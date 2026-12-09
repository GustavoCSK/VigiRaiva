<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Services\AnimalService;
use VigiRaiva\Services\OccurrenceService;
use VigiRaiva\Services\StaffService;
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

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
Migrator::run($db, dirname(__DIR__) . '/database/migrations');
check((int) $db->query('SELECT COUNT(*) FROM matilhas')->fetchColumn() === 0, 'matilhas table exists (empty)');
check((int) $db->query('SELECT COUNT(*) FROM matilha_membros')->fetchColumn() === 0, 'matilha_membros table exists (empty)');

$db->prepare('INSERT INTO usuarios (usuario,senha_hash) VALUES (?,?)')->execute(['synthetic', password_hash('synthetic-password-123', PASSWORD_DEFAULT)]);
$root = sys_get_temp_dir() . '/vigi-m4-' . bin2hex(random_bytes(5));
mkdir($root);
$boundary = new Boundary(dirname(__DIR__) . '/database/boundaries/canoinhas-ciga.geojson');
$data = ['tipo' => 'avistamento', 'latitude' => '-26.177', 'longitude' => '-50.393', 'origem_localizacao' => 'manual', 'porte' => 'medio', 'agressivo' => '0', 'saude' => 'saudavel', 'em_grupo' => '0'];
$occurrences = new OccurrenceService($db, $boundary, $root);
$staff = new StaffService($db);
$animals = new AnimalService($db, $staff);

$animalId = static function (int $id) use ($db): int {
    $stmt = $db->prepare('SELECT animal_id FROM ocorrencias WHERE id=?');
    $stmt->execute([$id]);
    return (int) $stmt->fetchColumn();
};

// Cria 7 ocorrências, cada uma com seu próprio animal (7 protocolos, 7 cadastros).
$ids = [];
for ($i = 1; $i <= 7; $i++) {
    $ids[] = (int) $occurrences->create($data, [], "m4-unif-occ-$i-abcdef")['id'];
}
$animalsIds = array_map($animalId, $ids);
check(count(array_unique($animalsIds)) === 7, '7 ocorrências geram 7 animais distintos');
$keep = $animalsIds[0];
$sources = array_slice($animalsIds, 1);

// T12: listagem paginada.
$listed = $animals->list(['pagina' => 1, 'limite' => 10]);
check(count($listed['items']) === 7, 'listagem retorna os 7 animais');
check($listed['total'] === 7, 'total de animais está correto');

// T12: detalhe com ocorrências, saúde e matilha.
$detail = $animals->detail($keep);
check(array_key_exists('houve_ataque', $detail['animal']), 'detalhe inclui saúde houve_ataque');
check(array_key_exists('vacinado', $detail['animal']), 'detalhe inclui saúde vacinado');
check(array_key_exists('castrado', $detail['animal']), 'detalhe inclui saúde castrado');
check(count($detail['ocorrencias']) === 1, 'animal começa com 1 ocorrência vinculada');
check(isset($detail['matilha']), 'detalhe inclui matilha');
check($detail['matilha'] === [], 'animal começa sem matilha');

// T12: complementação sanitária (saúde).
$patched = $animals->patch($keep, ['versao' => 1, 'houve_ataque' => 1, 'vacinado' => 1, 'castrado' => 'nao'], 1);
check($patched['animal']['houve_ataque'] === 1, 'houve_ataque complementado');
check($patched['animal']['vacinado'] === 1, 'vacinado complementado');
check($patched['animal']['castrado'] === 'nao', 'castrado complementado');
check($patched['animal']['versao'] === 2, 'versão incrementada após complementação');
check((int) $db->query('SELECT COUNT(*) FROM auditoria WHERE acao=\'complementar\' AND entidade=\'animal\'')->fetchColumn() === 1, 'auditoria registra complementação');
// Conflito de versão na complementação.
try {
    $animals->patch($keep, ['versao' => 1, 'vacinado' => 0], 1);
    check(false, 'conflito de versão não detectado na complementação');
} catch (ApiError $error) {
    check($error->status === 409, 'complementação com versão desatualizada retorna 409');
}

// T13/T14: unificação com 7 protocolos (1 do destino + 6 das origens).
$versoes = [(string) $keep => '2'];
foreach ($sources as $s) {
    $versoes[(string) $s] = '1';
}
$merge = $animals->merge([
    'manter_id' => $keep,
    'mesclar_ids' => $sources,
    'versoes' => $versoes,
    'resolucao' => ['houve_ataque' => 1, 'vacinado' => 1, 'castrado' => 'nao'],
], 1);
check($merge['animal']['situacao'] === 'consolidado', 'animal destino consolidado após unificação');
$detailA = $animals->detail($keep);
check(count($detailA['ocorrencias']) === 7, 'unificação moveu os 7 protocolos para o destino');
foreach ($sources as $source) {
    $animalD = $animals->detail($source);
    check($animalD['animal']['mesclado_em'] !== null, 'animal origem marcado como mesclado');
}
// Conflito de versão na unificação.
try {
    $versoesConflict = [(string) $keep => '99'];
    foreach ($sources as $s) {
        $versoesConflict[(string) $s] = '1';
    }
    $animals->merge([
        'manter_id' => $keep,
        'mesclar_ids' => $sources,
        'versoes' => $versoesConflict,
        'resolucao' => ['houve_ataque' => 1, 'vacinado' => 1, 'castrado' => 'nao'],
    ], 1);
    check(false, 'conflito de versão não detectado na unificação');
} catch (ApiError $error) {
    check($error->status === 409, 'unificação com versão desatualizada retorna 409');
}

// T14: correção auditada (desfaz vinculação de 2 ocorrências para um novo destino).
$target = $animalsIds[1];
$corrected = $animals->correct($merge['unificacao_id'], [
    'animal_destino_id' => $target,
    'ocorrencia_ids' => [$ids[1], $ids[2]],
    'versao' => (int) $db->query("SELECT versao FROM animais WHERE id=$target")->fetchColumn(),
    'motivo' => 'Vínculo sintético incorreto',
], 1);
check($corrected['animal_destino_id'] === $target, 'correção aponta para destino alvo');
check($animalId($ids[1]) === $target, 'ocorrência retorna para o destino após correção');
check($animalId($ids[2]) === $target, 'ocorrência retorna para o destino após correção');
check((int) $db->query("SELECT COUNT(*) FROM auditoria WHERE acao='corrigir_unificacao'")->fetchColumn() === 1, 'auditoria registra correção de unificação');

// T12/T13: matilha — criar matilhas e consultar membros.
$stamp = gmdate('Y-m-d\TH:i:s\Z');
$db->exec("INSERT INTO matilhas (nome,situacao,criado_em,atualizado_em) VALUES ('Matilha Centro','ativa','$stamp','$stamp')");
$matilha1 = (int) $db->lastInsertId();
$db->exec("INSERT INTO matilhas (nome,situacao,criado_em,atualizado_em) VALUES ('Matilha Norte','ativa','$stamp','$stamp')");
$matilha2 = (int) $db->lastInsertId();

// Consulta matilha de um animal sem membros.
$consulta = $animals->matilha($keep);
check($consulta['animal_id'] === $keep, 'consulta de matilha retorna animal_id');
check($consulta['matilhas'] === [], 'animal sem matilha retorna lista vazia');

// T12/T13: matilha PATCH — adicionar membros (gestor/admin).
$updated = $animals->matilhaUpdate($keep, ['versao' => 3, 'adicionar' => [$matilha1]], 1);
check(in_array($matilha1, array_column($updated['matilhas'], 'id')), 'animal adicionado à matilha 1');
check($animals->detail($keep)['animal']['versao'] === 4, 'versão incrementada após gestão de matilha');
// Adicionar mesma matilha novamente deve falhar.
try {
    $animals->matilhaUpdate($keep, ['versao' => 4, 'adicionar' => [$matilha1]], 1);
    check(false, 'adicionar matilha duplicada não detectado');
} catch (ApiError $error) {
    check($error->status === 422, 'adicionar matilha duplicada retorna 422');
}
// Conflito de versão na matilha.
try {
    $animals->matilhaUpdate($keep, ['versao' => 3, 'adicionar' => [$matilha2]], 1);
    check(false, 'conflito de versão não detectado na matilha');
} catch (ApiError $error) {
    check($error->status === 409, 'matilha com versão desatualizada retorna 409');
}
// Adicionar segunda matilha.
$updated = $animals->matilhaUpdate($keep, ['versao' => 4, 'adicionar' => [$matilha2]], 1);
check(count($updated['matilhas']) === 2, 'animal pertence a duas matilhas');
// Remover uma matilha.
$updated = $animals->matilhaUpdate($keep, ['versao' => 5, 'remover' => [$matilha1]], 1);
check(count($updated['matilhas']) === 1, 'matilha removida com sucesso');
check($updated['matilhas'][0]['id'] === $matilha2, 'matilha restante é a esperada');
// Remover matilha da qual não é membro deve falhar.
try {
    $animals->matilhaUpdate($keep, ['versao' => 6, 'remover' => [$matilha1]], 1);
    check(false, 'remover matilha inexistente não detectado');
} catch (ApiError $error) {
    check($error->status === 422, 'remover matilha da qual não é membro retorna 422');
}
// Detalhe reflete matilha atual.
$detailAfter = $animals->detail($keep);
check(count($detailAfter['matilha']) === 1, 'detalhe reflete matilha atualizada');
check($detailAfter['matilha'][0]['id'] === $matilha2, 'detalhe mostra a matilha correta');

@rmdir($root);
echo "OK $checks checks\n";
