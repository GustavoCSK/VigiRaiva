<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Support\UploadGuard;

$root = dirname(__DIR__);
$quarantine = in_array('--quarantine-orphans', $argv, true);
$lock = UploadGuard::acquire($root);
try {
    $result = UploadGuard::inspect(database(), $root, $quarantine);
} finally {
    UploadGuard::release($lock);
}
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
exit(($result['missing'] || $result['orphan'] || $result['temporary']) ? 1 : 0);
