<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Paginacao;
use App\Core\Request;
use App\Core\Response;
use App\Services\AnimalService;

/**
 * Cadastro de animais (RN05, RN10).
 */
final class AnimalController
{
    /**
     * @param AnimalService $animalService
     */
    public function __construct(private readonly AnimalService $animalService)
    {
    }

    /**
     * GET /api/animais
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function listar(Request $request, array $parametros): Response
    {
        $paginacao = Paginacao::deQuery($request->query());
        $resultado = $this->animalService->listar($request->query(), $paginacao);

        return Response::json($resultado['itens'], 200, $paginacao->metadados($resultado['total']));
    }

    /**
     * GET /api/animais/{id}
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function detalhar(Request $request, array $parametros): Response
    {
        return Response::json($this->animalService->detalhar($parametros['id']));
    }

    /**
     * POST /api/animais
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function criar(Request $request, array $parametros): Response
    {
        return Response::json($this->animalService->criar($request->corpo(), $request->usuarioLogado()), 201);
    }

    /**
     * POST /api/animais/juntar-registros  { registro_ids: [..], animal_id?: n }
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function juntarRegistros(Request $request, array $parametros): Response
    {
        return Response::json($this->animalService->juntarRegistros($request->corpo(), $request->usuarioLogado()));
    }

    /**
     * PUT /api/animais/{id}
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function atualizar(Request $request, array $parametros): Response
    {
        return Response::json($this->animalService->atualizar($parametros['id'], $request->corpo()));
    }

    /**
     * DELETE /api/animais/{id}
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function excluir(Request $request, array $parametros): Response
    {
        $this->animalService->excluir($parametros['id']);

        return Response::semConteudo();
    }
}
