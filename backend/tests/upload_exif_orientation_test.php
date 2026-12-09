<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Services\OccurrenceService;
use VigiRaiva\Support\Boundary;
use VigiRaiva\Support\Migrator;

function assertImage(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function withExifOrientation(string $jpeg, int $orientation): string
{
    $tiff = 'II' . pack('v', 42) . pack('V', 8) . pack('v', 1)
        . pack('v', 0x0112) . pack('v', 3) . pack('V', 1)
        . pack('v', $orientation) . pack('v', 0) . pack('V', 0);
    $payload = "Exif\0\0" . $tiff;
    $app1 = "\xFF\xE1" . pack('n', strlen($payload) + 2) . $payload;
    return substr($jpeg, 0, 2) . $app1 . substr($jpeg, 2);
}

function expectedGrid(int $orientation): array
{
    return match ($orientation) {
        1 => [['A', 'B', 'C'], ['D', 'E', 'F']],
        2 => [['C', 'B', 'A'], ['F', 'E', 'D']],
        3 => [['F', 'E', 'D'], ['C', 'B', 'A']],
        4 => [['D', 'E', 'F'], ['A', 'B', 'C']],
        5 => [['A', 'D'], ['B', 'E'], ['C', 'F']],
        6 => [['D', 'A'], ['E', 'B'], ['F', 'C']],
        7 => [['F', 'C'], ['E', 'B'], ['D', 'A']],
        8 => [['C', 'F'], ['B', 'E'], ['A', 'D']],
        default => throw new InvalidArgumentException('Unsupported fixture orientation'),
    };
}

function assertPixels(string $path, array $grid, string $label): void
{
    $bytes = file_get_contents($path);
    assertImage($bytes !== false && substr($bytes, 0, 4) === 'RIFF' && substr($bytes, 8, 4) === 'WEBP', "$label has invalid WebP container");
    $total = strlen($bytes);
    assertImage(unpack('V', substr($bytes, 4, 4))[1] + 8 === $total, "$label has invalid RIFF size");
    for ($offset = 12; $offset < $total;) {
        assertImage($offset + 8 <= $total, "$label has a truncated chunk header");
        $type = substr($bytes, $offset, 4);
        $size = unpack('V', substr($bytes, $offset + 4, 4))[1];
        assertImage(!in_array($type, ['EXIF', 'XMP ', 'ICCP'], true), "$label retained metadata chunk $type");
        $offset += 8 + $size + ($size % 2);
        assertImage($offset <= $total, "$label has a truncated chunk");
    }
    $image = imagecreatefromwebp($path);
    assertImage($image !== false, "$label was not saved as readable WebP");
    $width = imagesx($image);
    $height = imagesy($image);
    $columns = count($grid[0]);
    $rows = count($grid);
    assertImage($width === $columns * 40 && $height === $rows * 40, "$label has wrong oriented dimensions");
    $colors = [
        'A' => [220, 30, 30],
        'B' => [30, 220, 30],
        'C' => [30, 30, 220],
        'D' => [20, 220, 220],
        'E' => [220, 20, 220],
        'F' => [220, 220, 20],
    ];
    foreach ($grid as $row => $cells) {
        foreach ($cells as $column => $expected) {
            $rgb = imagecolorsforindex($image, imagecolorat($image, $column * 40 + 20, $row * 40 + 20));
            foreach (['red', 'green', 'blue'] as $index => $channel) {
                assertImage(abs($rgb[$channel] - $colors[$expected][$index]) <= 55, "$label pixel $expected is misplaced or corrupted");
            }
        }
    }
}

function removeTree(string $path): void
{
    if (!is_dir($path)) {
        if (is_file($path)) {
            unlink($path);
        }
        return;
    }
    foreach (array_diff(scandir($path), ['.', '..']) as $entry) {
        removeTree($path . DIRECTORY_SEPARATOR . $entry);
    }
    rmdir($path);
}

$root = sys_get_temp_dir() . '/vigi-exif-' . bin2hex(random_bytes(6));
mkdir($root . '/storage/uploads/ocorrencias', 0770, true);
mkdir($root . '/storage/locks', 0770, true);
try {
    $db = new PDO('sqlite:' . $root . '/test.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('PRAGMA foreign_keys=ON');
    Migrator::run($db, dirname(__DIR__) . '/database/migrations');

    $source = imagecreatetruecolor(120, 80);
    $palette = [
        'A' => [220, 30, 30], 'B' => [30, 220, 30], 'C' => [30, 30, 220],
        'D' => [20, 220, 220], 'E' => [220, 20, 220], 'F' => [220, 220, 20],
    ];
    $cells = [['A', 'B', 'C'], ['D', 'E', 'F']];
    foreach ($cells as $row => $line) {
        foreach ($line as $column => $label) {
            $color = imagecolorallocate($source, ...$palette[$label]);
            imagefilledrectangle($source, $column * 40, $row * 40, ($column + 1) * 40 - 1, ($row + 1) * 40 - 1, $color);
        }
    }
    ob_start();
    imagejpeg($source, null, 100);
    $jpeg = ob_get_clean();

    $service = new OccurrenceService(
        $db,
        new Boundary(dirname(__DIR__) . '/database/boundaries/canoinhas-ciga.geojson'),
        $root,
    );
    $input = [
        'tipo' => 'avistamento', 'latitude' => '-26.177', 'longitude' => '-50.393',
        'origem_localizacao' => 'manual', 'porte' => 'medio', 'agressivo' => '0',
        'saude' => 'saudavel', 'em_grupo' => '0',
    ];

    for ($orientation = 1; $orientation <= 8; $orientation++) {
        $path = $root . "/orientation-$orientation.jpg";
        file_put_contents($path, withExifOrientation($jpeg, $orientation));
        $exif = @exif_read_data($path, 'IFD0', true, false);
        assertImage((int) ($exif['IFD0']['Orientation'] ?? 0) === $orientation, "Fixture EXIF orientation $orientation was not readable");
        $result = $service->create($input, [['tmp_name' => $path, 'error' => UPLOAD_ERR_OK]], "orientation-test-$orientation");
        $relative = $db->query('SELECT caminho FROM fotos WHERE ocorrencia_id=' . (int) $result['id'])->fetchColumn();
        $webp = $root . '/' . $relative;
        assertPixels($webp, expectedGrid($orientation), "EXIF orientation $orientation");
    }

    $plainJpeg = $root . '/no-exif.jpg';
    file_put_contents($plainJpeg, $jpeg);
    $plainExif = @exif_read_data($plainJpeg, 'IFD0', true, false);
    assertImage(!isset($plainExif['IFD0']['Orientation']), 'No-EXIF JPEG fixture unexpectedly contains orientation metadata');
    $plainResult = $service->create($input, [['tmp_name' => $plainJpeg, 'error' => UPLOAD_ERR_OK]], 'orientation-test-no-exif');
    $plainRelative = $db->query('SELECT caminho FROM fotos WHERE ocorrencia_id=' . (int) $plainResult['id'])->fetchColumn();
    assertPixels($root . '/' . $plainRelative, expectedGrid(1), 'JPEG without EXIF');

    foreach (['png' => 'imagepng', 'gif' => 'imagegif', 'webp' => 'imagewebp'] as $format => $encoder) {
        $path = $root . '/plain.' . $format;
        $encoder($source, $path);
        $result = $service->create($input, [['tmp_name' => $path, 'error' => UPLOAD_ERR_OK]], 'format-test-' . $format . '-0001');
        $relative = $db->query('SELECT caminho FROM fotos WHERE ocorrencia_id=' . (int) $result['id'])->fetchColumn();
        assertPixels($root . '/' . $relative, expectedGrid(1), strtoupper($format) . ' upload');
    }

    echo "OK EXIF orientations 1-8, mirrored orientations, metadata stripping, no-EXIF JPEG, PNG, GIF, and WebP\n";
} finally {
    removeTree($root);
}
