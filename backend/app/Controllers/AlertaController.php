<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Paginacao;
use App\Core\Request;
use App\Core\Response;
use App\Services\AlertaService;

/**
 * Alertas de mordedura com estado lido/não lido por usuário (RN03).
 */
final class AlertaController
{
    /**
     * @param AlertaService $alertaService
     */
    public function __construct(private readonly AlertaService $alertaService)
    {
    }

    /**
     * GET /api/alertas?situacao=nao_lidos|lidos|todos
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function listar(Request $request, array $parametros): Response
    {
        $paginacao = Paginacao::deQuery($request->query());
        $situacao = (string) ($request->query()['situacao'] ?? 'todos');
        $resultado = $this->alertaService->listar($request->usuarioLogado(), $situacao, $paginacao);

        return Response::json($resultado['itens'], 200, $paginacao->metadados($resultado['total']));
    }

    /**
     * GET /api/alertas/contagem
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function contagem(Request $request, array $parametros): Response
    {
        return Response::json(['nao_lidos' => $this->alertaService->contarNaoLidos($request->usuarioLogado())]);
    }

    /**
     * PATCH /api/alertas/{id}/lido
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function marcarLido(Request $request, array $parametros): Response
    {
        $this->alertaService->marcarLido($parametros['id'], $request->usuarioLogado());

        return Response::semConteudo();
    }

    /**
     * DELETE /api/alertas/{id}/lido
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function marcarNaoLido(Request $request, array $parametros): Response
    {
        $this->alertaService->marcarNaoLido($parametros['id'], $request->usuarioLogado());

        return Response::semConteudo();
    }

    /**
     * POST /api/alertas/marcar-todos-lidos
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function marcarTodosLidos(Request $request, array $parametros): Response
    {
        $this->alertaService->marcarTodosLidos($request->usuarioLogado());

        return Response::semConteudo();
    }
}
