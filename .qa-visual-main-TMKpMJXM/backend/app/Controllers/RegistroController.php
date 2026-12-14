<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Paginacao;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\FiltroRegistro;
use App\Services\RegistroService;

/**
 * Registros no painel: lista, mapa, detalhe, cadastro interno, edição,
 * status, vínculo com animal e exclusão.
 */
final class RegistroController
{
    /**
     * @param RegistroService $registroService
     */
    public function __construct(private readonly RegistroService $registroService)
    {
    }

    /**
     * GET /api/registros
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function listar(Request $request, array $parametros): Response
    {
        $paginacao = Paginacao::deQuery($request->query());
        $resultado = $this->registroService->listar(FiltroRegistro::deDados($request->query()), $paginacao);

        return Response::json($resultado['itens'], 200, $paginacao->metadados($resultado['total']));
    }

    /**
     * GET /api/registros/galeria  (filtros RN11 + sem_animal=1)
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function galeria(Request $request, array $parametros): Response
    {
        $query = $request->query();
        $paginacao = Paginacao::deQuery($query);
        $semAnimal = ($query['sem_animal'] ?? '') === '1';
        $resultado = $this->registroService->listarGaleria(FiltroRegistro::deDados($query), $semAnimal, $paginacao);

        return Response::json($resultado['itens'], 200, $paginacao->metadados($resultado['total']));
    }

    /**
     * GET /api/registros/mapa
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function mapa(Request $request, array $parametros): Response
    {
        return Response::json($this->registroService->listarParaMapa(FiltroRegistro::deDados($request->query())));
    }

    /**
     * GET /api/registros/{id}
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function detalhar(Request $request, array $parametros): Response
    {
        return Response::json($this->registroService->detalhar($parametros['id']));
    }

    /**
     * POST /api/registros (multipart/form-data)
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function criar(Request $request, array $parametros): Response
    {
        $criado = $this->registroService->criarInterno($request->corpo(), $request->arquivos('fotos'), $request->usuarioLogado());

        return Response::json($criado, 201);
    }

    /**
     * PUT /api/registros/{id}
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function atualizar(Request $request, array $parametros): Response
    {
        return Response::json($this->registroService->atualizar($parametros['id'], $request->corpo()));
    }

    /**
     * PATCH /api/registros/{id}/status
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function alterarStatus(Request $request, array $parametros): Response
    {
        $v = new Validator($request->corpo());
        $statusId = $v->inteiro('status_id', true, 1, PHP_INT_MAX, 'Escolha o novo status.');
        $observacao = $v->texto('observacao', false, 500);
        $v->lancarSeHouverErros();

        $registro = $this->registroService->alterarStatus($parametros['id'], $statusId, $observacao, $request->usuarioLogado());

        return Response::json($registro);
    }

    /**
     * PATCH /api/registros/{id}/animal
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function vincularAnimal(Request $request, array $parametros): Response
    {
        $v = new Validator($request->corpo());
        $animalId = $v->inteiro('animal_id', false, 1);
        $v->lancarSeHouverErros();

        return Response::json($this->registroService->vincularAnimal($parametros['id'], $animalId));
    }

    /**
     * DELETE /api/registros/{id}
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function excluir(Request $request, array $parametros): Response
    {
        $this->registroService->excluir($parametros['id']);

        return Response::semConteudo();
    }
}
