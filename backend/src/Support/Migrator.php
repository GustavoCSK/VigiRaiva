<?php
declare(strict_types=1);
namespace VigiRaiva\Support;

use PDO;

final class Migrator
{
    public static function run(PDO $db, string $directory): void
    {
        if ($db->inTransaction()) {
            throw new \LogicException('Migrations require a connection without an active transaction');
        }
        $db->exec('CREATE TABLE IF NOT EXISTS migrations (name TEXT PRIMARY KEY, applied_at TEXT NOT NULL)');
        foreach (glob($directory . '/*.sql') as $file) {
            $name = basename($file);
            $stmt = $db->prepare('SELECT 1 FROM migrations WHERE name = ?');
            $stmt->execute([$name]);
            if ($stmt->fetchColumn()) {
                continue;
            }
            $rebuildsStatus = $name === '011_status_codes_expand.sql';
            $foreignKeys = (int) $db->query('PRAGMA foreign_keys')->fetchColumn();
            if ($rebuildsStatus) {
                // SQLite ignores foreign_keys changes inside a transaction.
                $db->exec('PRAGMA foreign_keys = OFF');
            }
            try {
                $db->beginTransaction();
                $db->exec(file_get_contents($file));
                if ($name === '003_bairro_state.sql') {
                    TerritoryBackfill::run($db, new Territory(dirname($directory) . '/boundaries'));
                }
                if ($rebuildsStatus && $db->query('PRAGMA foreign_key_check')->fetch() !== false) {
                    throw new \RuntimeException('Status migration would break foreign key references');
                }
                $stmt = $db->prepare('INSERT INTO migrations VALUES (?, ?)');
                $stmt->execute([$name, \VigiRaiva\Support\Clock::now()]);
                $db->commit();
            } catch (\Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $e;
            } finally {
                if ($rebuildsStatus) {
                    $db->exec('PRAGMA foreign_keys = ' . $foreignKeys);
                }
            }
        }
    }
}
