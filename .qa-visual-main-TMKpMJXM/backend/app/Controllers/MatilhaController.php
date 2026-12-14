<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\MatilhaService;

/**
 * Matilhas (RN08).
 */
final class MatilhaController
{
    /**
     * @param MatilhaService $matilhaService
     */
    public function __construct(private readonly MatilhaService $matilhaService)
    {
    }

    /**
     * GET /api/matilhas
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function listar(Request $request, array $parametros): Response
    {
        return Response::json($this->matilhaService->listar());
    }

    /**
     * GET /api/matilhas/{id}
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function detalhar(Request $request, array $parametros): Response
    {
        return Response::json($this->matilhaService->detalhar($parametros['id']));
    }

    /**
     * POST /api/matilhas
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function criar(Request $request, array $parametros): Response
    {
        return Response::json($this->matilhaService->criar($request->corpo(), $request->usuarioLogado()), 201);
    }

    /**
     * PUT /api/matilhas/{id}
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function atualizar(Request $request, array $parametros): Response
    {
        return Response::json($this->matilhaService->atualizar($parametros['id'], $request->corpo()));
    }

    /**
     * DELETE /api/matilhas/{id}
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function excluir(Request $request, array $parametros): Response
    {
        $this->matilhaService->excluir($parametros['id']);

        return Response::semConteudo();
    }
}
