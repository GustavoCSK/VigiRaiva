<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Bairro do município, com geometria GeoJSON e caixa limite (RN09).
 */
final class Bairro extends Modelo
{
    public int $id;
    public string $nome;
    public string $geojson;
    public float $minLat;
    public float $maxLat;
    public float $minLng;
    public float $maxLng;

    /**
     * Teste rápido antes do ponto-em-polígono, que é mais caro.
     *
     * @param float $latitude
     * @param float $longitude
     * @return bool
     */
    public function caixaContem(float $latitude, float $longitude): bool
    {
        return $latitude >= $this->minLat && $latitude <= $this->maxLat
            && $longitude >= $this->minLng && $longitude <= $this->maxLng;
    }
}
