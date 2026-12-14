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
use App\Repositories\TentativaLoginRepository;
use App\Repositories\UsuarioRepository;

/**
 * Login, logout e troca de senha dos usuários do painel.
 */
final class AutenticacaoService
{
    /**
     * Hash bcrypt (custo 12, o padrão do PHP 8.4+) de um texto aleatório
     * descartado. Usado quando o e-mail não existe: a verificação leva o mesmo
     * tempo que a de um usuário real, sem calcular um hash novo a cada pedido
     * (o que deixava a resposta mais lenta e revelava quais e-mails existem).
     */
    private const HASH_FICTICIO = '$2y$12$ORE/sBTIrtiIckldhEfxdOL32ip756t0cdBJ3ZCqQkmpg4Sc1mfyq';

    /**
     * @param UsuarioRepository        $usuarioRepository
     * @param TentativaLoginRepository $tentativaLoginRepository
     */
    public function __construct(
        private readonly UsuarioRepository $usuarioRepository,
        private readonly TentativaLoginRepository $tentativaLoginRepository,
    ) {
    }

    /**
     * Autentica e abre a sessão.
     *
     * @param array<string, mixed> $dados email e senha.
     * @return array{usuario: array<string, mixed>, csrf_token: string}
     * @throws HttpException 401 com mensagem genérica; 429 se o e-mail está bloqueado.
     */
    public function entrar(array $dados): array
    {
        $v = new Validator($dados);
        $email = $v->email('email', true);
        $senha = (string) ($dados['senha'] ?? '');
        $v->lancarSeHouverErros();

        // Contra força bruta: depois de muitas falhas, recusa até a senha certa.
        $chave = hash('sha256', (string) $email);
        $agora = time();
        $janela = Config::obter('senha.bloqueio_login_minutos') * 60;
        if ($this->tentativaLoginRepository->contarDesde($chave, $agora - $janela) >= Config::obter('senha.max_falhas_login')) {
            throw new HttpException(
                429,
                'MUITAS_TENTATIVAS',
                'Muitas tentativas de login com este e-mail. Aguarde ' . Config::obter('senha.bloqueio_login_minutos') . ' minutos e tente de novo.'
            );
        }

        $usuario = $this->usuarioRepository->buscarPorEmail((string) $email);
        // Sem usuário, compara com um hash fixo para a resposta levar o
        // mesmo tempo e não revelar quais e-mails estão cadastrados.
        $senhaConfere = password_verify($senha, $usuario?->senhaHash ?? self::HASH_FICTICIO);

        if ($usuario === null || !$senhaConfere || !$usuario->ativo) {
            $this->tentativaLoginRepository->registrar($chave, $agora, $agora - $janela);
            sleep(Config::obter('senha.atraso_falha_segundos'));
            throw new HttpException(401, 'CREDENCIAIS_INVALIDAS', 'E-mail ou senha inválidos.');
        }

        $this->tentativaLoginRepository->limpar($chave);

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
