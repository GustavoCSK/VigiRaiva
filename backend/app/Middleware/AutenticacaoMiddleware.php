<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Config;
use App\Core\Exceptions\NaoAutorizadoException;
use App\Core\Request;
use App\Core\Session;
use App\Repositories\UsuarioRepository;

/**
 * Garante que a requisição vem de um usuário logado, ativo e com a sessão
 * dentro do prazo de inatividade. Preenche $request->usuario.
 */
final class AutenticacaoMiddleware
{
    public const CHAVE_USUARIO = 'usuario_id';
    public const CHAVE_ULTIMO_ACESSO = 'ultimo_acesso';

    /**
     * @param UsuarioRepository $usuarioRepository
     */
    public function __construct(private readonly UsuarioRepository $usuarioRepository)
    {
    }

    /**
     * @param Request $request
     * @throws NaoAutorizadoException
     */
    public function processar(Request $request): void
    {
        if (!Session::iniciar(false)) {
            throw new NaoAutorizadoException();
        }

        $usuarioId = Session::obter(self::CHAVE_USUARIO);
        if (!is_int($usuarioId)) {
            throw new NaoAutorizadoException();
        }

        $ultimoAcesso = (int) Session::obter(self::CHAVE_ULTIMO_ACESSO);
        if (time() - $ultimoAcesso > Config::obter('sessao.inatividade_segundos')) {
            Session::destruir();
            throw new NaoAutorizadoException('Sua sessão expirou. Faça login novamente.');
        }

        $usuario = $this->usuarioRepository->buscarPorId($usuarioId);
        if ($usuario === null || !$usuario->ativo) {
            Session::destruir();
            throw new NaoAutorizadoException();
        }

        Session::definir(self::CHAVE_ULTIMO_ACESSO, time());
        $request->usuario = $usuario;
    }
}
