<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Validator;
use App\Repositories\BairroRepository;
use App\Repositories\RegistroRepository;
use InvalidArgumentException;

/**
 * Regras geográficas: limites do município e identificação do bairro (RN09).
 *
 * As geometrias seguem o GeoJSON: coordenadas na ordem [longitude, latitude].
 */
final class GeoService
{
    /**
     * @param BairroRepository   $bairroRepository
     * @param RegistroRepository $registroRepository
     */
    public function __construct(
        private readonly BairroRepository $bairroRepository,
        private readonly RegistroRepository $registroRepository
    ) {
    }

    /**
     * Valida se as coordenadas estão dentro da caixa limite do município.
     *
     * @param float|null $latitude
     * @param float|null $longitude
     * @param Validator  $validador Recebe o erro, se houver, no campo "localizacao".
     */
    public function validarNoMunicipio(?float $latitude, ?float $longitude, Validator $validador): void
    {
        if ($latitude === null || $longitude === null) {
            $validador->adicionarErro('localizacao', 'Informe o local: use o GPS ou toque no mapa.');
            return;
        }

        $limites = Config::obter('limites_municipio');
        $dentro = $latitude >= $limites['min_lat'] && $latitude <= $limites['max_lat']
            && $longitude >= $limites['min_lng'] && $longitude <= $limites['max_lng'];

        if (!$dentro) {
            $validador->adicionarErro('localizacao', 'O local informado fica fora do município de Canoinhas. Ajuste o ponto no mapa.');
        }
    }

    /**
     * Encontra o bairro que contém o ponto.
     *
     * Aplica RN09: se nenhum polígono contiver o ponto, devolve null
     * ("bairro não identificado").
     *
     * @param float $latitude
     * @param float $longitude
     * @return array{id: int, nome: string}|null
     */
    public function identificarBairro(float $latitude, float $longitude): ?array
    {
        foreach ($this->bairroRepository->listarCandidatos($latitude, $longitude) as $bairro) {
            $geometria = json_decode($bairro->geojson, true);
            if (is_array($geometria) && $this->geometriaContem($geometria, $longitude, $latitude)) {
                return ['id' => $bairro->id, 'nome' => $bairro->nome];
            }
        }

        return null;
    }

    /**
     * Importa um GeoJSON FeatureCollection de bairros.
     *
     * @param string $conteudo JSON do arquivo.
     * @return int Quantidade de bairros importados ou atualizados.
     * @throws InvalidArgumentException Quando o arquivo não tem o formato esperado.
     */
    public function importarGeoJson(string $conteudo): int
    {
        $colecao = json_decode($conteudo, true);
        if (!is_array($colecao) || ($colecao['type'] ?? '') !== 'FeatureCollection' || !is_array($colecao['features'] ?? null)) {
            throw new InvalidArgumentException('O arquivo precisa ser um GeoJSON do tipo FeatureCollection.');
        }

        $total = 0;
        foreach ($colecao['features'] as $indice => $feicao) {
            $propriedades = $feicao['properties'] ?? [];
            $nome = trim((string) ($propriedades['nome'] ?? $propriedades['name'] ?? $propriedades['NOME'] ?? ''));
            $geometria = $feicao['geometry'] ?? null;

            if ($nome === '' || !is_array($geometria) || !in_array($geometria['type'] ?? '', ['Polygon', 'MultiPolygon'], true)) {
                throw new InvalidArgumentException("Feature #{$indice}: é preciso ter a propriedade \"nome\" e geometria Polygon ou MultiPolygon.");
            }

            $this->bairroRepository->salvarPorNome($nome, json_encode($geometria), $this->calcularCaixa($geometria));
            $total++;
        }

        return $total;
    }

    /**
     * Recalcula o bairro de todos os registros (útil depois de importar bairros).
     *
     * @return int Quantidade de registros cujo bairro mudou.
     */
    public function recalcularBairrosDosRegistros(): int
    {
        $alterados = 0;
        foreach ($this->registroRepository->listarCoordenadas() as $registro) {
            $bairroId = $this->identificarBairro((float) $registro['latitude'], (float) $registro['longitude'])['id'] ?? null;
            if ($bairroId !== $registro['bairro_id']) {
                $this->registroRepository->atualizarBairro((int) $registro['id'], $bairroId);
                $alterados++;
            }
        }

        return $alterados;
    }

    /**
     * @param array<string, mixed> $geometria Polygon ou MultiPolygon.
     * @param float                $x         Longitude.
     * @param float                $y         Latitude.
     * @return bool
     */
    private function geometriaContem(array $geometria, float $x, float $y): bool
    {
        $poligonos = match ($geometria['type'] ?? '') {
            'Polygon'      => [$geometria['coordinates']],
            'MultiPolygon' => $geometria['coordinates'],
            default        => [],
        };

        foreach ($poligonos as $aneis) {
            if ($this->poligonoContem($aneis, $x, $y)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Um polígono contém o ponto se o anel externo o contém e nenhum furo o contém.
     *
     * @param list<list<array{0: float, 1: float}>> $aneis Primeiro anel = contorno; demais = furos.
     * @param float                                 $x
     * @param float                                 $y
     * @return bool
     */
    private function poligonoContem(array $aneis, float $x, float $y): bool
    {
        if ($aneis === [] || !$this->anelContem($aneis[0], $x, $y)) {
            return false;
        }

        foreach (array_slice($aneis, 1) as $furo) {
            if ($this->anelContem($furo, $x, $y)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Algoritmo ray casting: conta quantas arestas um raio horizontal cruza.
     * Número ímpar de cruzamentos = ponto dentro.
     *
     * @param list<array{0: float, 1: float}> $anel
     * @param float                           $x
     * @param float                           $y
     * @return bool
     */
    private function anelContem(array $anel, float $x, float $y): bool
    {
        $dentro = false;
        $quantidade = count($anel);

        for ($i = 0, $j = $quantidade - 1; $i < $quantidade; $j = $i++) {
            [$xi, $yi] = $anel[$i];
            [$xj, $yj] = $anel[$j];

            $cruza = (($yi > $y) !== ($yj > $y))
                && ($x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi);
            if ($cruza) {
                $dentro = !$dentro;
            }
        }

        return $dentro;
    }

    /**
     * Caixa limite de uma geometria, usada como pré-filtro na consulta.
     *
     * @param array<string, mixed> $geometria
     * @return array{min_lat: float, max_lat: float, min_lng: float, max_lng: float}
     */
    private function calcularCaixa(array $geometria): array
    {
        $longitudes = [];
        $latitudes = [];
        $coletar = static function (array $no) use (&$coletar, &$longitudes, &$latitudes): void {
            // Uma posição GeoJSON é [lng, lat] (ou [lng, lat, altitude]).
            if (isset($no[0]) && is_numeric($no[0])) {
                $longitudes[] = (float) $no[0];
                $latitudes[] = (float) $no[1];
                return;
            }
            foreach ($no as $filho) {
                $coletar($filho);
            }
        };
        $coletar($geometria['coordinates']);

        return [
            'min_lat' => min($latitudes),
            'max_lat' => max($latitudes),
            'min_lng' => min($longitudes),
            'max_lng' => max($longitudes),
        ];
    }
}
