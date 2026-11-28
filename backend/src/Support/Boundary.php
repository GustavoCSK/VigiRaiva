<?php
declare(strict_types=1);
namespace VigiRaiva\Support;

final class Boundary {
    private array $rings;

    public function __construct(string $file) {
        $feature = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        if (($feature['geometry']['type'] ?? null) !== 'Polygon') { throw new \RuntimeException('Unsupported municipal boundary'); }
        $this->rings = $feature['geometry']['coordinates'];
    }

    public function contains(float $latitude, float $longitude): bool {
        if (!$this->inRing($this->rings[0], $longitude, $latitude)) { return false; }
        foreach (array_slice($this->rings, 1) as $hole) {
            if ($this->inRing($hole, $longitude, $latitude)) { return false; }
        }
        return true;
    }

    private function inRing(array $ring, float $x, float $y): bool {
        $inside = false;
        $count = count($ring);
        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            [$xi, $yi] = $ring[$i];
            [$xj, $yj] = $ring[$j];
            $cross = ($xj - $xi) * ($y - $yi) - ($yj - $yi) * ($x - $xi);
            if (abs($cross) < 1e-10 && $x >= min($xi, $xj) - 1e-10 && $x <= max($xi, $xj) + 1e-10 && $y >= min($yi, $yj) - 1e-10 && $y <= max($yi, $yj) + 1e-10) { return true; }
            if (($yi > $y) !== ($yj > $y) && $x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi) { $inside = !$inside; }
        }
        return $inside;
    }
}
