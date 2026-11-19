<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;
use Throwable;

/**
 * Ponto central que transforma uma requisição em resposta.
 *
 * É o único lugar onde exceções viram respostas de erro, para que os
 * controllers não precisem de try/catch.
 */
final class Aplicacao
{
    /**
     * @param Router $router Roteador já com as rotas carregadas.
     */
    public function __construct(private readonly Router $router)
    {
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function executar(Request $request): Response
    {
        try {
            return $this->router->despachar($request);
        } catch (HttpException $erro) {
            return Response::erro($erro);
        } catch (Throwable $erro) {
            Log::erro($erro, $request->caminho);

            $mensagem = Config::emProducao()
                ? 'Ocorreu um erro inesperado. Tente novamente em instantes.'
                : 'Erro interno: ' . $erro->getMessage();

            return Response::erro(new HttpException(500, 'ERRO_INTERNO', $mensagem));
        }
    }
}
