<?php
declare(strict_types=1);

/**
 * capacity_seed.php — Geração de dados sintéticos para teste de capacidade M5 T17.
 *
 * Uso: php capacity_seed.php <DB_PATH> [backend_root]
 *
 * Gera 10.000 ocorrências sintéticas (1000 animais x 10 ocorrências cada):
 * - 50% ataque / 50% avistamento
 * - 50 bairros distribuídos + "sem bairro"
 * - Status: 70% pendente, 30% concluído (com status_eventos)
 * - 20% das ocorrências com 1-3 fotos WebP sintéticas (GD)
 * - Seed fixo (42) para reprodutibilidade
 */

if ($argc < 2) {
    fwrite(STDERR, "Uso: php {$argv[0]} <DB_PATH> [backend_root]\n");
    exit(1);
}

$dbPath = $argv[1];
$backendRoot = $argv[2] ?? __DIR__ . '/..';

require $backendRoot . '/bootstrap.php';

$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec('PRAGMA journal_mode = WAL');

$seed = 42;
mt_srand($seed);

$zone = new \DateTimeZone('America/Sao_Paulo');
$utc = new \DateTimeZone('UTC');

// Garante que as migrações estejam aplicadas
VigiRaiva\Support\Migrator::run($db, $backendRoot . '/database/migrations');

// Usuário sintético para auditoria/autor
$db->prepare('INSERT OR IGNORE INTO usuarios (usuario, senha_hash) VALUES (?, ?)')
    ->execute(['cap-synthetic', password_hash('synthetic-password-123', PASSWORD_DEFAULT)]);
$userId = (int) $db->query("SELECT id FROM usuarios WHERE usuario='cap-synthetic'")->fetchColumn();

// Status ids
$statusPendente = (int) $db->query("SELECT id FROM status WHERE codigo='pendente'")->fetchColumn();
$statusConcluido = (int) $db->query("SELECT id FROM status WHERE codigo='concluido'")->fetchColumn();

// Limpa dados anteriores de capacidade (idempotente)
$db->exec('DELETE FROM fotos');
$db->exec('DELETE FROM lesoes');
$db->exec('DELETE FROM andamentos');
$db->exec('DELETE FROM status_eventos');
$db->exec('DELETE FROM ocorrencias');
$db->exec('DELETE FROM animais');
$db->exec('DELETE FROM repasses_contato');
$db->exec('DELETE FROM unificacoes');
$db->exec('DELETE FROM auditoria');

// Cria 50 bairros + "sem bairro" (NULL)
$bairros = [];
for ($i = 1; $i <= 50; $i++) {
    $bairros[] = 'Bairro ' . str_pad((string) $i, 3, '0', STR_PAD_LEFT);
}

// Cria 1000 animais
$stamp = gmdate('Y-m-d\TH:i:s\Z');
$animalIds = [];
for ($i = 1; $i <= 1000; $i++) {
    $codigo = 'AN-CAP-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT);
    $db->prepare('INSERT INTO animais (codigo, situacao, versao) VALUES (?, "provisorio", 1)')
        ->execute([$codigo]);
    $animalIds[] = (int) $db->lastInsertId();
}

// Tipos e categorias
$tipos = ['mordedura', 'arranhao', 'lambedura'];
$categorias = ['ataque', 'avistamento'];
$portes = ['pequeno', 'medio', 'grande'];
$saudes = ['saudavel', 'ferido', 'doente'];

// Geração em lotes para performance
$batchSize = 1000;
$totalOccurrences = 10000;
$occurrencesPerAnimal = 10;

$occStmt = $db->prepare(
    'INSERT INTO ocorrencias
     (protocolo, animal_id, tipo, categoria, contato, enviada_em, latitude, longitude,
      origem_localizacao, precisao_m, porte, agressivo, saude, em_grupo, quantidade_grupo,
      andamento, descricao_andamento, primeira_leitura_em, primeira_leitura_por, versao, status_id)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);

$eventStmt = $db->prepare(
    'INSERT INTO status_eventos
     (ocorrencia_id, andamento_id, autor_id, data, status_anterior_id, status_novo_id,
      status_anterior_nome, status_novo_nome, categoria_anterior, categoria_nova, descricao)
     VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);

$auditStmt = $db->prepare(
    'INSERT INTO auditoria (autor_id, acao, entidade, entidade_id, data, detalhes)
     VALUES (?, ?, ?, ?, ?, ?)'
);

$andamentoStmt = $db->prepare(
    'INSERT INTO andamentos (ocorrencia_id, autor_id, data, anterior, novo, descricao)
     VALUES (?, ?, ?, ?, ?, ?)'
);

$db->beginTransaction();
$occCount = 0;
$photoDir = $backendRoot . '/storage/uploads/ocorrencias';
if (!is_dir($photoDir)) {
    mkdir($photoDir, 0770, true);
}

for ($animalIdx = 0; $animalIdx < count($animalIds); $animalIdx++) {
    $animalId = $animalIds[$animalIdx];
    for ($j = 0; $j < $occurrencesPerAnimal; $j++) {
        $occCount++;
        $protocolo = 'OC-CAP-' . str_pad((string) $occCount, 6, '0', STR_PAD_LEFT);

        $isAtaque = mt_rand(0, 1) === 0;
        $categoria = $isAtaque ? 'ataque' : 'avistamento';
        $tipo = $isAtaque ? 'mordedura' : 'avistamento';
        $contato = $isAtaque ? $tipos[mt_rand(0, 2)] : null;

        // Data entre Jan-2026 e Dez-2026 em UTC, distribuída
        $days = mt_rand(0, 364);
        $hours = mt_rand(0, 23);
        $minutes = mt_rand(0, 59);
        $seconds = mt_rand(0, 59);
        $dt = (new \DateTimeImmutable('2026-01-01 00:00:00', $utc))
            ->modify("+{$days} days +{$hours} hours +{$minutes} minutes +{$seconds} seconds");
        $enviadaEm = $dt->format('Y-m-d\TH:i:s\Z');

        $lat = -26.0 + mt_rand(-1000, 1000) / 10000;
        $lon = -50.0 + mt_rand(-1000, 1000) / 10000;

        $bairroId = mt_rand(0, 50) === 0 ? null : (string) mt_rand(1, 50);

        $porte = $portes[mt_rand(0, 2)];
        $agressivo = mt_rand(0, 1);
        $saude = $saudes[mt_rand(0, 2)];
        $emGrupo = mt_rand(0, 1);
        $qtdGrupo = $emGrupo ? mt_rand(2, 20) : null;

        // Status: 70% pendente, 30% concluído
        $isConcluido = mt_rand(1, 100) <= 30;
        $statusId = $isConcluido ? $statusConcluido : $statusPendente;
        $andamento = $isConcluido ? 'concluido' : 'pendente';

        $primeiraLeitura = null;
        $primeiraLeituraPor = null;

        $occStmt->execute([
            $protocolo, $animalId, $tipo, $categoria, $contato, $enviadaEm,
            $lat, $lon, 'manual', mt_rand(1, 50), $porte, $agressivo, $saude,
            $emGrupo, $qtdGrupo, $andamento, null, $primeiraLeitura, $primeiraLeituraPor, 1, $statusId
        ]);
        $ocorrenciaId = (int) $db->lastInsertId();

        // status_eventos para concluídos
        if ($isConcluido) {
            $eventData = $dt->modify('+1 day')->format('Y-m-d\TH:i:s\Z');
            $eventStmt->execute([
                $ocorrenciaId, $userId, $eventData,
                $statusPendente, $statusConcluido,
                'Pendente', 'Concluído', 'aberto', 'fechado', null
            ]);
            $andamentoStmt->execute([
                $ocorrenciaId, $userId, $eventData, 'pendente', 'concluido', null
            ]);
            $auditStmt->execute([
                $userId, 'status', 'ocorrencia', $ocorrenciaId, $eventData,
                json_encode(['status_anterior_id' => $statusPendente, 'status_novo_id' => $statusConcluido])
            ]);
        }

        // Fotos: 20% das ocorrências com 1-3 WebP sintéticos
        if (mt_rand(1, 100) <= 20) {
            $nFotos = mt_rand(1, 3);
            for ($k = 1; $k <= $nFotos; $k++) {
                $img = imagecreatetruecolor(100, 100);
                $color = imagecolorallocate($img, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255));
                imagefilledrectangle($img, 0, 0, 99, 99, $color);
                $photoName = $ocorrenciaId . '-' . $k . '.webp';
                $photoPath = $photoDir . '/' . $photoName;
                imagewebp($img, $photoPath);

                $db->prepare(
                    'INSERT INTO fotos (ocorrencia_id, sequencia, caminho) VALUES (?, ?, ?)'
                )->execute([$ocorrenciaId, $k, 'storage/uploads/ocorrencias/' . $photoName]);
            }
        }

        if ($occCount % $batchSize === 0) {
            echo "Geradas {$occCount} ocorrências...\n";
        }
    }
}

$db->commit();
echo "Geradas {$occCount} ocorrências sintéticas em {$dbPath}\n";
echo "Animais: " . count($animalIds) . "\n";
echo "Bairros: " . count($bairros) . " + sem bairro\n";
echo "Seed: {$seed}\n";
