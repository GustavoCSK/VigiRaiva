<?php
declare(strict_types=1);
namespace VigiRaiva\Support;

use PDO;

final class Migrator
{
    public static function run(PDO $db, string $directory): void
    {
        $db->exec('CREATE TABLE IF NOT EXISTS migrations (name TEXT PRIMARY KEY, applied_at TEXT NOT NULL)');
        foreach (glob($directory . '/*.sql') as $file) {
            $name = basename($file);
            $stmt = $db->prepare('SELECT 1 FROM migrations WHERE name = ?');
            $stmt->execute([$name]);
            if ($stmt->fetchColumn()) {
                continue;
            }
            $db->beginTransaction();
            try {
                $db->exec(file_get_contents($file));
                if ($name === '003_bairro_state.sql') {
                    TerritoryBackfill::run($db, new Territory(dirname($directory) . '/boundaries'));
                }
                $stmt = $db->prepare('INSERT INTO migrations VALUES (?, ?)');
                $stmt->execute([$name, gmdate('Y-m-d\TH:i:s\Z')]);
                $db->commit();
            } catch (\Throwable $e) {
                $db->rollBack();
                throw $e;
            }
        }
    }
}
