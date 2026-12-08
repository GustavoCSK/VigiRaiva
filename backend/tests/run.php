<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Support\Boundary;

$checks = 0;
function check(bool $condition, string $name): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException($name);
    }
    $checks++;
}

$boundary = new Boundary(dirname(__DIR__) . '/database/boundaries/canoinhas-ciga.geojson');
check($boundary->contains(-26.177, -50.393), 'Canoinhas center is inside');
check(!$boundary->contains(-25.428, -49.273), 'Curitiba is outside');
check(!$boundary->contains(0, 0), 'zero point is outside');

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
VigiRaiva\Support\Migrator::run($db, dirname(__DIR__) . '/database/migrations');
VigiRaiva\Support\Migrator::run($db, dirname(__DIR__) . '/database/migrations');
check((int) $db->query('SELECT COUNT(*) FROM migrations')->fetchColumn() >= 1, 'migrations apply once');
check((int) $db->query('PRAGMA foreign_keys')->fetchColumn() === 1, 'foreign keys enabled');
$serviceRoot = sys_get_temp_dir() . '/vigi-test-' . bin2hex(random_bytes(5));
mkdir($serviceRoot);
$service = new VigiRaiva\Services\OccurrenceService($db, $boundary, $serviceRoot);
$data = ['tipo' => 'avistamento', 'latitude' => '-26.177', 'longitude' => '-50.393', 'origem_localizacao' => 'manual', 'porte' => 'medio', 'agressivo' => '0', 'saude' => 'saudavel', 'em_grupo' => '0'];
$first = $service->create($data, [], 'test-key-123456789');
check($first['status'] === 201 && $first['protocolo'] === 'OC-000001', 'creation returns persisted protocol');
$again = $service->create($data, [], 'test-key-123456789');
check($again['status'] === 200 && $again['id'] === $first['id'], 'retry is idempotent');
check((int) $db->query('SELECT COUNT(*) FROM ocorrencias')->fetchColumn() === 1, 'retry did not insert another row');
try {
    $service->create($data + ['nome' => 'Pessoa'], [], 'another-key-123456789');
    throw new RuntimeException('Expected validation error');
} catch (VigiRaiva\Support\ApiError $error) {
    check($error->status === 422, 'sighting rejects personal data');
}
try {
    $service->create($data + ['nome' => ''], [], 'empty-contact-key-123456789');
    throw new RuntimeException('Expected validation error');
} catch (VigiRaiva\Support\ApiError $error) {
    check($error->status === 422, 'sighting rejects even empty personal fields');
}
try {
    $service->create(array_replace($data, ['latitude' => '0']), [], 'third-key-123456789');
    throw new RuntimeException('Expected boundary error');
} catch (VigiRaiva\Support\ApiError $error) {
    check(isset($error->fields['localizacao']), 'municipal boundary enforced');
}
$image = imagecreatetruecolor(8, 8);
$photoPath = $serviceRoot . '/test.png';
imagepng($image, $photoPath);
$photo = [['tmp_name' => $photoPath, 'error' => UPLOAD_ERR_OK]];
$withPhoto = $service->create($data, $photo, 'photo-key-123456789');
$savedPath = $serviceRoot . '/storage/uploads/ocorrencias/002-1.webp';
check(is_file($savedPath) && getimagesize($savedPath)[2] === IMAGETYPE_WEBP, 'photo stored as real WebP');
check($db->query('SELECT caminho FROM fotos')->fetchColumn() === 'storage/uploads/ocorrencias/002-1.webp', 'database stores relative path');
$photoPdf = (new VigiRaiva\Services\ReportService($db, new VigiRaiva\Services\StaffService($db), $serviceRoot))->generate(['incluir_fotos' => true]);
check(str_contains($photoPdf, '/Subtype /Image'), 'selected photos embedded in PDF');
try {
    $service->create($data, array_fill(0, 6, $photo), 'six-photo-key-123456789');
    throw new RuntimeException('Expected photo limit error');
} catch (VigiRaiva\Support\ApiError $error) {
    check($error->status === 422, 'sixth photo rejected');
}
try {
    $service->create(array_replace($data, ['porte' => 'grande']), [], 'test-key-123456789');
    throw new RuntimeException('Expected idempotency conflict');
} catch (VigiRaiva\Support\ApiError $error) {
    check($error->status === 409, 'same key with different data conflicts');
}
$db->prepare('INSERT INTO usuarios (usuario,senha_hash) VALUES (?,?)')->execute(['test-user', password_hash('synthetic-password-123', PASSWORD_DEFAULT)]);
session_start();
$auth = new VigiRaiva\Services\AuthService($db);
try {
    $auth->login('test-user', 'wrong');
    throw new RuntimeException('Expected login failure');
} catch (VigiRaiva\Support\ApiError $error) {
    check($error->status === 401, 'wrong password rejected');
}
$login = $auth->login('test-user', 'synthetic-password-123');
check($login['usuario']['usuario'] === 'test-user' && strlen($login['csrf_token']) === 64, 'login creates session and CSRF token');
try {
    $auth->checkCsrf('bad');
    throw new RuntimeException('Expected CSRF failure');
} catch (VigiRaiva\Support\ApiError $error) {
    check($error->status === 403, 'bad CSRF rejected');
}
$auth->checkCsrf($login['csrf_token']);
$auth->logout();
$staff = new VigiRaiva\Services\StaffService($db);
$animals = new VigiRaiva\Services\AnimalService($db, $staff);
$listed = $staff->list(['pagina' => 1, 'limite' => 1]);
check($listed['total'] === 2 && count($listed['items']) === 1, 'staff list paginates');
$read1 = $staff->read(1, 1);
$read2 = $staff->read(1, 1);
check($read1 === $read2 && $staff->list(['lida' => '0'])['total'] === 1, 'reading is global and idempotent');
$patched = $staff->patch(1, ['versao' => 1, 'categoria' => 'ataque', 'contato' => 'arranhao', 'lesoes' => ['arranhao']], 1);
check($patched['ocorrencia']['contato'] === 'arranhao' && $patched['ocorrencia']['versao'] === 2, 'classification updates with version');
try {
    $staff->patch(1, ['versao' => 1], 1);
    throw new RuntimeException('Expected conflict');
} catch (VigiRaiva\Support\ApiError $error) {
    check($error->status === 409, 'stale edit rejected');
}
$progress = $staff->progress(1, ['versao' => 2, 'andamento' => 'concluido', 'descricao' => ''], 1);
check($progress['ocorrencia']['andamento'] === 'concluido' && count($progress['historico_andamentos']) === 1, 'progress history retained');
$merged = $animals->merge(['manter_id' => 1, 'mesclar_ids' => [2], 'versoes' => ['1' => 1, '2' => 1], 'resolucao' => ['houve_ataque' => null, 'vacinado' => null, 'castrado' => null]], 1);
check($merged['animal']['situacao'] === 'consolidado' && $staff->detail(2)['ocorrencia']['animal_id'] === 1, 'merge preserves incidents and shares animal');
check($staff->list(['vacinado' => 'nao_informado'])['total'] === 2, 'unknown animal filter matches NULL');
$corrected = $animals->correct($merged['unificacao_id'], ['ocorrencia_ids' => [2], 'animal_destino_id' => 2, 'versao' => 2, 'motivo' => 'Vínculo sintético incorreto'], 1);
check($corrected['animal_destino_id'] === 2 && $staff->detail(2)['ocorrencia']['animal_id'] === 2, 'audited correction restores an animal link');
$analytics = new VigiRaiva\Services\AnalyticsService($db, $staff);
$month = (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m');
$totals = $analytics->indicators($month);
check($totals['total'] === 2 && $totals['ataques'] === 1 && $totals['avistamentos'] === 1, 'monthly totals reconcile');
check($analytics->map(['modo' => 'ataques'])['total'] === 1, 'attack map reflects classification');
$pdf = (new VigiRaiva\Services\ReportService($db, $staff))->generate(['campos' => ['protocolo'], 'incluir_mapa' => true]);
check(str_starts_with($pdf, '%PDF-1.4') && str_contains($pdf, 'OC-000001'), 'PDF includes selectable protocol text');
@unlink($photoPath);
@unlink($savedPath);
@rmdir(dirname($savedPath));
@rmdir(dirname(dirname($savedPath)));
@rmdir($serviceRoot . '/storage/tmp');
@rmdir(dirname(dirname(dirname($savedPath))));
@rmdir($serviceRoot);
echo "OK $checks checks\n";
