<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\Bairro;
use App\Repositories\BairroRepository;

/**
 * Lista de bairros para filtros e para desenhar os contornos no mapa.
 *
 * Por ser só leitura e sem regra de negócio, usa o repositório diretamente.
 */
final class BairroController
{
    /**
     * @param BairroRepository $bairroRepository
     */
    public function __construct(private readonly BairroRepository $bairroRepository)
    {
    }

    /**
     * GET /api/bairros (?geometria=1 inclui o GeoJSON)
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function listar(Request $request, array $parametros): Response
    {
        if (($request->query()['geometria'] ?? '') !== '1') {
            return Response::json($this->bairroRepository->listarNomes());
        }

        return Response::json(array_map(static fn (Bairro $bairro): array => [
            'id'        => $bairro->id,
            'nome'      => $bairro->nome,
            'geometria' => json_decode($bairro->geojson, true),
        ], $this->bairroRepository->listarComGeometria()));
    }
}
