<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\AvaliacaoSaudeService;

/**
 * Aba Saúde de um registro de agressão (RN02).
 */
final class AvaliacaoSaudeController
{
    /**
     * @param AvaliacaoSaudeService $avaliacaoService
     */
    public function __construct(private readonly AvaliacaoSaudeService $avaliacaoService)
    {
    }

    /**
     * GET /api/registros/{id}/avaliacao
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function obter(Request $request, array $parametros): Response
    {
        return Response::json($this->avaliacaoService->obter($parametros['id']));
    }

    /**
     * PUT /api/registros/{id}/avaliacao
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function salvar(Request $request, array $parametros): Response
    {
        $avaliacao = $this->avaliacaoService->salvar($parametros['id'], $request->corpo(), $request->usuarioLogado());

        return Response::json($avaliacao);
    }
}
