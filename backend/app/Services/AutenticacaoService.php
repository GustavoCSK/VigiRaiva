<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\ValidacaoException;
use App\Core\Session;
use App\Core\Validator;
use App\Middleware\AutenticacaoMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Models\Usuario;
use App\Repositories\UsuarioRepository;

/**
 * Login, logout e troca de senha dos usuários do painel.
 */
final class AutenticacaoService
{
    /**
     * @param UsuarioRepository $usuarioRepository
     */
    public function __construct(private readonly UsuarioRepository $usuarioRepository)
    {
    }

    /**
     * Autentica e abre a sessão.
     *
     * @param array<string, mixed> $dados email e senha.
     * @return array{usuario: array<string, mixed>, csrf_token: string}
     * @throws HttpException 401 com mensagem genérica.
     */
    public function entrar(array $dados): array
    {
        $v = new Validator($dados);
        $email = $v->email('email', true);
        $senha = (string) ($dados['senha'] ?? '');
        $v->lancarSeHouverErros();

        $usuario = $this->usuarioRepository->buscarPorEmail((string) $email);
        // Sem usuário, compara com um hash qualquer para a resposta levar o
        // mesmo tempo e não revelar quais e-mails estão cadastrados.
        $senhaConfere = password_verify($senha, $usuario?->senhaHash ?? password_hash('', PASSWORD_DEFAULT));

        if ($usuario === null || !$senhaConfere || !$usuario->ativo) {
            sleep(Config::obter('senha.atraso_falha_segundos'));
            throw new HttpException(401, 'CREDENCIAIS_INVALIDAS', 'E-mail ou senha inválidos.');
        }

        if (password_needs_rehash($usuario->senhaHash, PASSWORD_DEFAULT)) {
            $this->usuarioRepository->atualizarSenha($usuario->id, password_hash($senha, PASSWORD_DEFAULT));
        }

        Session::iniciar(true);
        Session::regenerar();
        Session::definir(AutenticacaoMiddleware::CHAVE_USUARIO, $usuario->id);
        Session::definir(AutenticacaoMiddleware::CHAVE_ULTIMO_ACESSO, time());

        return ['usuario' => $usuario->paraArrayPublico(), 'csrf_token' => CsrfMiddleware::tokenDaSessao()];
    }

    /**
     * Encerra a sessão.
     */
    public function sair(): void
    {
        Session::destruir();
    }

    /**
     * Dados do usuário logado para o frontend.
     *
     * @param Usuario $usuario
     * @return array{usuario: array<string, mixed>, csrf_token: string}
     */
    public function dadosDaSessao(Usuario $usuario): array
    {
        return ['usuario' => $usuario->paraArrayPublico(), 'csrf_token' => CsrfMiddleware::tokenDaSessao()];
    }

    /**
     * @param Usuario              $usuario
     * @param array<string, mixed> $dados senha_atual e nova_senha.
     * @throws ValidacaoException
     */
    public function trocarSenha(Usuario $usuario, array $dados): void
    {
        $tamanhoMinimo = Config::obter('senha.tamanho_minimo');
        $atual = (string) ($dados['senha_atual'] ?? '');
        $nova = (string) ($dados['nova_senha'] ?? '');

        $erros = [];
        if (!password_verify($atual, $usuario->senhaHash)) {
            $erros['senha_atual'] = 'Senha atual incorreta.';
        }
        if (mb_strlen($nova) < $tamanhoMinimo) {
            $erros['nova_senha'] = "A nova senha precisa ter ao menos {$tamanhoMinimo} caracteres.";
        }
        if ($erros !== []) {
            throw new ValidacaoException($erros);
        }

        $this->usuarioRepository->atualizarSenha($usuario->id, password_hash($nova, PASSWORD_DEFAULT));
    }
}
