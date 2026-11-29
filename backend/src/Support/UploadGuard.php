<?php
declare(strict_types=1);
namespace VigiRaiva\Support;

use PDO;

final class UploadGuard
{
    /** @return resource */
    public static function acquire(string $root)
    {
        $directory = $root . '/storage/locks';
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new \RuntimeException('Cannot create upload lock directory');
        }
        $handle = fopen($directory . '/uploads.lock', 'c+');
        if (!$handle || !flock($handle, LOCK_EX)) {
            throw new \RuntimeException('Cannot acquire upload lock');
        }
        return $handle;
    }

    /** @param resource $handle */
    public static function release($handle): void
    {
        flock($handle, LOCK_UN);
        fclose($handle);
    }

    /** Caller holds the shared upload lock. */
    public static function inspect(PDO $db, string $root, bool $quarantine): array
    {
        $directory = $root . '/storage/uploads/ocorrencias';
        $expected = [];
        foreach ($db->query('SELECT caminho FROM fotos') as $row) {
            $expected[$root . '/' . $row['caminho']] = true;
        }
        $missing = [];
        foreach ($expected as $path => $_) {
            if (!is_file($path)) {
                $missing[] = str_replace($root . '/', '', $path);
            }
        }
        $orphan = [];
        foreach (glob($directory . '/*.webp') ?: [] as $path) {
            if (!isset($expected[$path])) {
                $orphan[] = basename($path);
            }
        }
        $temporary = array_map('basename', glob($root . '/storage/tmp/vigi-webp-*') ?: []);
        if ($quarantine && ($orphan || $temporary)) {
            $quarantineDirectory = $root . '/storage/tmp/quarantine';
            if (!is_dir($quarantineDirectory) && !mkdir($quarantineDirectory, 0770, true) && !is_dir($quarantineDirectory)) {
                throw new \RuntimeException('Cannot create upload quarantine');
            }
            foreach ($orphan as $name) {
                self::move($directory . '/' . $name, $quarantineDirectory, $name);
            }
            foreach ($temporary as $name) {
                self::move($root . '/storage/tmp/' . $name, $quarantineDirectory, $name);
            }
        }
        return ['missing' => $missing, 'orphan' => $orphan, 'temporary' => $temporary, 'quarantined' => $quarantine];
    }

    private static function move(string $source, string $directory, string $name): void
    {
        $target = $directory . '/' . bin2hex(random_bytes(16)) . '-' . $name;
        if (file_exists($target) || !rename($source, $target)) {
            throw new \RuntimeException('Cannot quarantine interrupted upload');
        }
    }
}
