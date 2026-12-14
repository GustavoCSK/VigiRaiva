<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\FiltroRegistro;
use App\Services\EstatisticaService;

/**
 * Estatísticas do painel com os filtros RN11.
 */
final class EstatisticaController
{
    /**
     * @param EstatisticaService $estatisticaService
     */
    public function __construct(private readonly EstatisticaService $estatisticaService)
    {
    }

    /**
     * GET /api/estatisticas
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function obter(Request $request, array $parametros): Response
    {
        return Response::json($this->estatisticaService->obter(FiltroRegistro::deDados($request->query())));
    }
}
