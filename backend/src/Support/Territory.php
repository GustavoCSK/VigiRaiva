<?php
declare(strict_types=1);
namespace VigiRaiva\Support;

final class Territory
{
    private array $municipal;
    private Boundary $municipalShape;
    private array $bairros;
    private array $boundaries;

    public function __construct(string $directory, ?array $features = null)
    {
        $this->municipal = json_decode(file_get_contents($directory . '/canoinhas-ciga.geojson'), true, 512, JSON_THROW_ON_ERROR);
        $collection = json_decode(file_get_contents($directory . '/bairros-ciga.geojson'), true, 512, JSON_THROW_ON_ERROR);
        $this->municipalShape = new Boundary($this->municipal);
        $this->bairros = $features ?? $collection['features'];
        foreach ($this->bairros as $feature) {
            $this->boundaries[$feature['properties']['id']] = new Boundary($feature);
        }
    }

    public function municipalBoundary(): Boundary
    {
        return $this->municipalShape;
    }

    public function bairroFor(float $latitude, float $longitude): ?string
    {
        return $this->classify($latitude, $longitude)['bairro_id'];
    }

    /** @return array{bairro_id:?string,bairro_estado:string} */
    public function classify(float $latitude, float $longitude): array
    {
        if (!$this->municipalShape->contains($latitude, $longitude)) {
            return ['bairro_id' => null, 'bairro_estado' => 'fora_municipio'];
        }
        $matches = [];
        foreach ($this->boundaries as $id => $boundary) {
            if ($boundary->contains($latitude, $longitude)) {
                $matches[] = $id;
            }
        }
        if (count($matches) > 1) {
            return ['bairro_id' => null, 'bairro_estado' => 'ambiguo'];
        }
        if (!$matches) {
            return ['bairro_id' => null, 'bairro_estado' => 'sem_cobertura'];
        }
        return ['bairro_id' => $matches[0], 'bairro_estado' => 'determinado'];
    }

    public function publicData(): array
    {
        return ['crs' => 'CRS:84', 'fonte' => 'CigaGEO Canoinhas', 'limite' => $this->municipal, 'bairros' => $this->bairros];
    }
}
