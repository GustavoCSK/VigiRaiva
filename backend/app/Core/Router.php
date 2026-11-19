<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\NaoEncontradoException;
use App\Enums\Perfil;
use App\Middleware\AutenticacaoMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\PerfilMiddleware;

/**
 * Roteador da API.
 *
 * Rotas públicas não passam por nenhum middleware (e não abrem sessão, RN04).
 * Rotas restritas passam por: autenticação → CSRF (se alteram dados) → perfil.
 */
final class Router
{
    /**
     * @var list<array{metodo: string, padrao: string, acao: array{0: class-string, 1: string}, perfis: list<Perfil>|null}>
     */
    private array $rotas = [];

    /**
     * @param Container $container Usado para criar controllers e middlewares.
     */
    public function __construct(private readonly Container $container)
    {
    }

    /**
     * Registra uma rota pública (sem login).
     *
     * @param string                          $metodo
     * @param string                          $caminho Ex.: "/publico/registros".
     * @param array{0: class-string, 1: string} $acao  [Controller::class, 'metodo'].
     */
    public function publica(string $metodo, string $caminho, array $acao): void
    {
        $this->adicionar($metodo, $caminho, $acao, null);
    }

    /**
     * Registra uma rota que exige login e um dos perfis informados.
     *
     * @param string                          $metodo
     * @param string                          $caminho Ex.: "/registros/{id}".
     * @param array{0: class-string, 1: string} $acao
     * @param list<Perfil>|null               $perfis  Perfis permitidos; null = todos.
     */
    public function restrita(string $metodo, string $caminho, array $acao, ?array $perfis = null): void
    {
        $this->adicionar($metodo, $caminho, $acao, $perfis ?? Perfil::cases());
    }

    /**
     * @param string                          $metodo
     * @param string                          $caminho
     * @param array{0: class-string, 1: string} $acao
     * @param list<Perfil>|null               $perfis
     */
    private function adicionar(string $metodo, string $caminho, array $acao, ?array $perfis): void
    {
        // Todos os parâmetros de rota do sistema são ids numéricos.
        $padrao = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>\d+)', $caminho) . '$#';

        $this->rotas[] = [
            'metodo' => strtoupper($metodo),
            'padrao' => $padrao,
            'acao'   => $acao,
            'perfis' => $perfis,
        ];
    }

    /**
     * Encontra a rota, aplica os middlewares e executa o controller.
     *
     * @param Request $request
     * @return Response
     * @throws NaoEncontradoException Quando nenhuma rota corresponde.
     */
    public function despachar(Request $request): Response
    {
        foreach ($this->rotas as $rota) {
            if ($rota['metodo'] !== $request->metodo
                || !preg_match($rota['padrao'], $request->caminho, $encontrados)) {
                continue;
            }

            if ($rota['perfis'] !== null) {
                $this->aplicarMiddlewaresRestritos($request, $rota['perfis']);
            }

            $parametros = array_map('intval', array_filter($encontrados, 'is_string', ARRAY_FILTER_USE_KEY));
            [$classe, $metodo] = $rota['acao'];

            return $this->container->obter($classe)->$metodo($request, $parametros);
        }

        throw new NaoEncontradoException('Rota não encontrada.');
    }

    /**
     * @param Request      $request
     * @param list<Perfil> $perfis
     */
    private function aplicarMiddlewaresRestritos(Request $request, array $perfis): void
    {
        $this->container->obter(AutenticacaoMiddleware::class)->processar($request);

        if ($request->alteraDados()) {
            (new CsrfMiddleware())->processar($request);
        }

        (new PerfilMiddleware($perfis))->processar($request);
    }
}
