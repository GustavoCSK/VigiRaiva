<?php
declare(strict_types=1);
namespace VigiRaiva\Support;

final class Boundary
{
    private array $polygons;

    public function __construct(string|array $file)
    {
        $feature = is_array($file) ? $file : json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        $type = $feature['geometry']['type'] ?? null;
        if (!in_array($type, ['Polygon', 'MultiPolygon'], true)) {
            throw new \RuntimeException('Unsupported municipal boundary');
        }
        $coordinates = $feature['geometry']['coordinates'];
        $this->polygons = $type === 'Polygon' ? [$coordinates] : $coordinates;
    }

    public function contains(float $latitude, float $longitude): bool
    {
        foreach ($this->polygons as $rings) {
            if (!$this->inRing($rings[0], $longitude, $latitude)) {
                continue;
            }
            $inHole = false;
            foreach (array_slice($rings, 1) as $hole) {
                if ($this->inRing($hole, $longitude, $latitude)) {
                    $inHole = true;
                    break;
                }
            }
            if (!$inHole) {
                return true;
            }
        }
        return false;
    }

    private function inRing(array $ring, float $x, float $y): bool
    {
        $inside = false;
        $count = count($ring);
        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            [$xi, $yi] = $ring[$i];
            [$xj, $yj] = $ring[$j];
            $cross = ($xj - $xi) * ($y - $yi) - ($yj - $yi) * ($x - $xi);
            if (abs($cross) < 1e-10 && $x >= min($xi, $xj) - 1e-10 && $x <= max($xi, $xj) + 1e-10 && $y >= min($yi, $yj) - 1e-10 && $y <= max($yi, $yj) + 1e-10) {
                return true;
            }
            if (($yi > $y) !== ($yj > $y) && $x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi) {
                $inside = !$inside;
            }
        }
        return $inside;
    }
}
