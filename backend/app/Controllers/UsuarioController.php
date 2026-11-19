<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\UsuarioService;

/**
 * Gestão de usuários (apenas admin).
 */
final class UsuarioController
{
    /**
     * @param UsuarioService $usuarioService
     */
    public function __construct(private readonly UsuarioService $usuarioService)
    {
    }

    /**
     * GET /api/usuarios
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function listar(Request $request, array $parametros): Response
    {
        return Response::json($this->usuarioService->listar());
    }

    /**
     * POST /api/usuarios
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function criar(Request $request, array $parametros): Response
    {
        return Response::json($this->usuarioService->criar($request->corpo()), 201);
    }

    /**
     * PUT /api/usuarios/{id}
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function atualizar(Request $request, array $parametros): Response
    {
        return Response::json($this->usuarioService->atualizar($parametros['id'], $request->corpo(), $request->usuarioLogado()));
    }
}
