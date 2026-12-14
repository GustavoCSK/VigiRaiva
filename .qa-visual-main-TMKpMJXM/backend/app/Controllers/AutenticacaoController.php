<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\AutenticacaoService;
use App\Services\TurnstileService;

/**
 * Login, logout, sessão atual e troca de senha.
 */
final class AutenticacaoController
{
    /**
     * @param AutenticacaoService $autenticacaoService
     * @param TurnstileService    $turnstileService
     */
    public function __construct(
        private readonly AutenticacaoService $autenticacaoService,
        private readonly TurnstileService $turnstileService
    ) {
    }

    /**
     * POST /api/auth/login
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function entrar(Request $request, array $parametros): Response
    {
        // Anti-robô (Cloudflare Turnstile) antes de conferir a senha.
        $this->turnstileService->verificar($request->corpo());

        return Response::json($this->autenticacaoService->entrar($request->corpo()));
    }

    /**
     * POST /api/auth/logout
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function sair(Request $request, array $parametros): Response
    {
        $this->autenticacaoService->sair();

        return Response::semConteudo();
    }

    /**
     * GET /api/auth/eu
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function eu(Request $request, array $parametros): Response
    {
        return Response::json($this->autenticacaoService->dadosDaSessao($request->usuarioLogado()));
    }

    /**
     * PUT /api/auth/senha
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function trocarSenha(Request $request, array $parametros): Response
    {
        $this->autenticacaoService->trocarSenha($request->usuarioLogado(), $request->corpo());

        return Response::semConteudo();
    }
}
