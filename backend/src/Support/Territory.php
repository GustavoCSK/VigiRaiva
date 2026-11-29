<?php
declare(strict_types=1);
namespace VigiRaiva\Support;

final class Territory
{
    private array $municipal;
    private array $bairros;
    private array $boundaries;

    public function __construct(string $directory)
    {
        $this->municipal = json_decode(file_get_contents($directory . '/canoinhas-ciga.geojson'), true, 512, JSON_THROW_ON_ERROR);
        $collection = json_decode(file_get_contents($directory . '/bairros-ciga.geojson'), true, 512, JSON_THROW_ON_ERROR);
        $this->bairros = $collection['features'];
        foreach ($this->bairros as $feature) {
            $this->boundaries[$feature['properties']['id']] = new Boundary($feature);
        }
    }

    public function municipalBoundary(): Boundary
    {
        return new Boundary($this->municipal);
    }

    public function bairroFor(float $latitude, float $longitude): ?string
    {
        foreach ($this->boundaries as $id => $boundary) {
            if ($boundary->contains($latitude, $longitude)) {
                return $id;
            }
        }
        return null;
    }

    public function publicData(): array
    {
        return ['crs' => 'CRS:84', 'fonte' => 'CigaGEO Canoinhas', 'limite' => $this->municipal, 'bairros' => $this->bairros];
    }
}
