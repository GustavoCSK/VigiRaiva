<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\StatusService;

/**
 * Cadastro de status (RN01).
 */
final class StatusController
{
    /**
     * @param StatusService $statusService
     */
    public function __construct(private readonly StatusService $statusService)
    {
    }

    /**
     * GET /api/status (?ativos=1 para só os ativos)
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function listar(Request $request, array $parametros): Response
    {
        $apenasAtivos = ($request->query()['ativos'] ?? '') === '1';

        return Response::json($this->statusService->listar($apenasAtivos));
    }

    /**
     * POST /api/status
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function criar(Request $request, array $parametros): Response
    {
        return Response::json($this->statusService->criar($request->corpo()), 201);
    }

    /**
     * PUT /api/status/{id}
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function atualizar(Request $request, array $parametros): Response
    {
        return Response::json($this->statusService->atualizar($parametros['id'], $request->corpo()));
    }

    /**
     * DELETE /api/status/{id}
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function excluir(Request $request, array $parametros): Response
    {
        $this->statusService->excluir($parametros['id']);

        return Response::semConteudo();
    }
}
