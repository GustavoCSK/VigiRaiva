<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Support\Migrator;

function statusMigrationCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$migrations = dirname(__DIR__) . '/database/migrations';
$fixture = sys_get_temp_dir() . '/vigi-status-migrations-' . bin2hex(random_bytes(5));
mkdir($fixture);
$legacy = $fixture . '/migrations';
mkdir($legacy);
mkdir($fixture . '/boundaries');
foreach (glob(dirname($migrations) . '/boundaries/*.geojson') as $file) {
    copy($file, $fixture . '/boundaries/' . basename($file));
}
try {
    foreach (glob($migrations . '/*.sql') as $file) {
        if (basename($file) >= '011_status_codes_expand.sql') {
            continue;
        }
        $sql = file_get_contents($file);
        if (basename($file) === '007_status_catalog.sql') {
            // Reproduce the deployed schema before its historical file was edited.
            $sql = str_replace("'pendente', 'em_atendimento', 'aguardando_amostra', 'concluido', 'cancelado'", "'pendente', 'concluido'", $sql);
        }
        file_put_contents($legacy . '/' . basename($file), $sql);
    }
    $db = new PDO('sqlite::memory:');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('PRAGMA foreign_keys = ON');
    Migrator::run($db, $legacy);
    $db->exec("INSERT INTO animais (id) VALUES (1)");
    $db->exec("INSERT INTO ocorrencias (id,animal_id,tipo,categoria,enviada_em,latitude,longitude,origem_localizacao,porte,agressivo,saude,em_grupo,status_id) VALUES (1,1,'avistamento','avistamento','2026-12-10T00:00:00Z',-26.177,-50.393,'manual','medio',0,'saudavel',0,1)");
    $db->exec("INSERT INTO fotos (ocorrencia_id,sequencia,caminho) VALUES (1,1,'storage/uploads/ocorrencias/001-1.webp')");
    $db->exec("INSERT INTO status_eventos (ocorrencia_id,data,status_novo_id,status_novo_nome,categoria_nova) VALUES (1,'2026-12-10T00:00:00Z',1,'Pendente','aberto')");
    $db->exec("INSERT INTO status (id,nome,categoria,codigo,ativo,criado_em,atualizado_em) VALUES (50,'Removed custom status','aberto',NULL,1,'synthetic','synthetic')");
    $db->exec('DELETE FROM status WHERE id=50');
    $tables = ['status', 'ocorrencias', 'fotos', 'status_eventos'];
    $before = [];
    foreach ($tables as $table) {
        $before[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    }
    $indexes = $db->query("SELECT name,sql FROM sqlite_master WHERE type='index' AND tbl_name='ocorrencias' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    $db->exec("CREATE TRIGGER preserve_occurrence_trigger AFTER UPDATE ON ocorrencias BEGIN SELECT 1; END");

    Migrator::run($db, $migrations);

    foreach ($tables as $table) {
        statusMigrationCheck($before[$table] === $db->query('SELECT * FROM ' . $table . ' ORDER BY id')->fetchAll(PDO::FETCH_ASSOC), 'Upgrade changed rows in ' . $table);
    }
    $afterIndexes = $db->query("SELECT name,sql FROM sqlite_master WHERE type='index' AND tbl_name='ocorrencias' AND name<>'idx_ocorrencias_instant' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    statusMigrationCheck($indexes === $afterIndexes, 'Upgrade lost occurrence indexes');
    statusMigrationCheck((int) $db->query("SELECT COUNT(*) FROM sqlite_master WHERE name='idx_ocorrencias_instant'")->fetchColumn() === 1, 'Upgrade missed instant index');
    statusMigrationCheck($db->query("SELECT COUNT(*) FROM sqlite_master WHERE name='preserve_occurrence_trigger'")->fetchColumn() === 1, 'Upgrade lost occurrence trigger');
    statusMigrationCheck($db->query('PRAGMA foreign_keys')->fetchColumn() === 1, 'Upgrade left foreign keys disabled');
    statusMigrationCheck($db->query('PRAGMA foreign_key_check')->fetchAll() === [], 'Upgrade broke foreign key references');
    statusMigrationCheck(!$db->inTransaction(), 'Upgrade left an open transaction');

    $insert = $db->prepare('INSERT INTO status (nome,categoria,codigo,ativo,criado_em,atualizado_em) VALUES (?,\'aberto\',?,1,\'synthetic\',\'synthetic\')');
    foreach (['em_atendimento', 'aguardando_amostra', 'cancelado'] as $code) {
        $insert->execute([$code, $code]);
        statusMigrationCheck((int) $db->lastInsertId() > 50, 'Upgrade reused a deleted status ID');
    }
    try {
        $insert->execute(['Invalid', 'unsupported']);
        throw new RuntimeException('Upgrade removed the status code constraint');
    } catch (PDOException) {
        // The expanded constraint must still reject unsupported codes.
    }
    $names = $db->query('SELECT name FROM migrations ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
    Migrator::run($db, $migrations);
    statusMigrationCheck($names === $db->query('SELECT name FROM migrations ORDER BY name')->fetchAll(PDO::FETCH_COLUMN), 'Upgrade was not idempotent');
    // The old 011 was recorded on empty databases but dropped these indexes.
    $db->exec("DELETE FROM migrations WHERE name='012_restore_occurrence_indexes.sql'");
    foreach ($indexes as $index) {
        if ($index['sql'] !== null) {
            $db->exec('DROP INDEX "' . str_replace('"', '""', $index['name']) . '"');
        }
    }
    $beforeRepair = $db->query('SELECT * FROM ocorrencias ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    $statusSequence = $db->query("SELECT seq FROM sqlite_sequence WHERE name='status'")->fetchColumn();
    Migrator::run($db, $migrations);
    statusMigrationCheck($indexes === $db->query("SELECT name,sql FROM sqlite_master WHERE type='index' AND tbl_name='ocorrencias' AND name<>'idx_ocorrencias_instant' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC), 'Already-applied 011 did not recover occurrence indexes');
    statusMigrationCheck($beforeRepair === $db->query('SELECT * FROM ocorrencias ORDER BY id')->fetchAll(PDO::FETCH_ASSOC), 'Index repair changed occurrence data');
    statusMigrationCheck($statusSequence === $db->query("SELECT seq FROM sqlite_sequence WHERE name='status'")->fetchColumn(), 'Index repair rebuilt the status catalog');
    statusMigrationCheck($db->query('PRAGMA foreign_key_check')->fetchAll() === [], 'Index repair broke references');
    Migrator::run($db, $migrations);
    statusMigrationCheck($indexes === $db->query("SELECT name,sql FROM sqlite_master WHERE type='index' AND tbl_name='ocorrencias' AND name<>'idx_ocorrencias_instant' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC), 'Index repair was not idempotent');

    $db->exec("DELETE FROM migrations WHERE name='011_status_codes_expand.sql'");
    $failing = $fixture . '/failing';
    mkdir($failing);
    try {
        $beforeRows = $db->query('SELECT * FROM ocorrencias ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        foreach ([0, 1] as $foreignKeys) {
            $db->exec('PRAGMA foreign_keys = ' . $foreignKeys);
            foreach ([
                'UPDATE ocorrencias SET status_id=999999;',
                'UPDATE ocorrencias SET status_id=NULL; INSERT INTO nonexistent_migration_table VALUES (1);',
            ] as $sql) {
                file_put_contents($failing . '/011_status_codes_expand.sql', $sql);
                $failed = false;
                try {
                    Migrator::run($db, $failing);
                } catch (RuntimeException $error) {
                    $failed = true;
                }
                statusMigrationCheck($failed, 'Migration accepted invalid references or SQL');
                statusMigrationCheck(!$db->inTransaction(), 'Failed migration left an open transaction');
                statusMigrationCheck($db->query('PRAGMA foreign_keys')->fetchColumn() === $foreignKeys, 'Failed migration changed foreign key enforcement');
                statusMigrationCheck($beforeRows === $db->query('SELECT * FROM ocorrencias ORDER BY id')->fetchAll(PDO::FETCH_ASSOC), 'Failed migration did not roll back its rows');
                statusMigrationCheck($db->query("SELECT COUNT(*) FROM migrations WHERE name='011_status_codes_expand.sql'")->fetchColumn() === 0, 'Failed migration was recorded as complete');
            }
        }
        $db->beginTransaction();
        try {
            try {
                Migrator::run($db, $failing);
                throw new RuntimeException('Status migration accepted an outer transaction');
            } catch (LogicException) {
                statusMigrationCheck($db->inTransaction(), 'Migration rolled back its caller transaction');
                statusMigrationCheck($db->query('PRAGMA foreign_keys')->fetchColumn() === 1, 'Migration changed caller foreign key enforcement');
            }
        } finally {
            $db->rollBack();
        }
        $db->exec('PRAGMA foreign_keys = OFF');
        Migrator::run($db, $migrations);
        statusMigrationCheck($db->query('PRAGMA foreign_keys')->fetchColumn() === 0, 'Successful migration changed disabled foreign key enforcement');
        $db->exec('PRAGMA foreign_keys = ON');
    } finally {
        unlink($failing . '/011_status_codes_expand.sql');
        rmdir($failing);
    }
    echo "OK populated legacy status upgrade, references, indexes, IDs, rollback and idempotency\n";
} finally {
    foreach (glob($legacy . '/*.sql') as $file) {
        unlink($file);
    }
    rmdir($legacy);
    foreach (glob($fixture . '/boundaries/*.geojson') as $file) {
        unlink($file);
    }
    rmdir($fixture . '/boundaries');
    rmdir($fixture);
}
