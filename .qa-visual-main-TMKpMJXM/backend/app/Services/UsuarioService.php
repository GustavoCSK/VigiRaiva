<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Exceptions\NaoEncontradoException;
use App\Core\Validator;
use App\Enums\Perfil;
use App\Models\Usuario;
use App\Repositories\UsuarioRepository;

/**
 * Cadastro de usuários do painel (apenas admin).
 *
 * Usuários não são excluídos, só desativados, para preservar a autoria do
 * histórico de status e das avaliações.
 */
final class UsuarioService
{
    private const NOME_MAX = 120;

    /**
     * @param UsuarioRepository $usuarioRepository
     */
    public function __construct(private readonly UsuarioRepository $usuarioRepository)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listar(): array
    {
        return array_map(
            static fn (Usuario $usuario): array => $usuario->paraArrayPublico(),
            $this->usuarioRepository->listar()
        );
    }

    /**
     * @param array<string, mixed> $dados nome, email, perfil, senha.
     * @return array<string, mixed> Usuário criado.
     */
    public function criar(array $dados): array
    {
        $v = new Validator($dados);
        $nome = $v->texto('nome', true, self::NOME_MAX, 'Informe o nome.');
        $email = $v->email('email', true);
        $perfil = $v->enum('perfil', Perfil::class, true, 'Escolha o perfil.');
        $senha = (string) ($dados['senha'] ?? '');
        $this->validarSenha($senha, $v);
        if ($email !== null && $this->usuarioRepository->emailEmUso($email)) {
            $v->adicionarErro('email', 'Este e-mail já está cadastrado.');
        }
        $v->lancarSeHouverErros();

        $id = $this->usuarioRepository->inserir([
            'nome'       => (string) $nome,
            'email'      => (string) $email,
            'senha_hash' => password_hash($senha, PASSWORD_DEFAULT),
            'perfil'     => $perfil->value,
        ]);

        return $this->buscar($id)->paraArrayPublico();
    }

    /**
     * Edita dados, perfil, situação e, opcionalmente, redefine a senha.
     *
     * O admin não pode desativar a si mesmo nem tirar o próprio perfil de
     * admin (evita ficar sem nenhum administrador).
     *
     * @param int                  $id
     * @param array<string, mixed> $dados
     * @param Usuario              $autor Admin que está editando.
     * @return array<string, mixed>
     * @throws NaoEncontradoException
     */
    public function atualizar(int $id, array $dados, Usuario $autor): array
    {
        $this->buscar($id);

        $v = new Validator($dados);
        $nome = $v->texto('nome', true, self::NOME_MAX, 'Informe o nome.');
        $email = $v->email('email', true);
        $perfil = $v->enum('perfil', Perfil::class, true, 'Escolha o perfil.');
        $ativo = $v->booleano('ativo', false) ?? true;
        $novaSenha = (string) ($dados['senha'] ?? '');

        if ($novaSenha !== '') {
            $this->validarSenha($novaSenha, $v);
        }
        if ($email !== null && $this->usuarioRepository->emailEmUso($email, $id)) {
            $v->adicionarErro('email', 'Este e-mail já está cadastrado.');
        }
        if ($id === $autor->id && !$ativo) {
            $v->adicionarErro('ativo', 'Você não pode desativar o próprio usuário.');
        }
        if ($id === $autor->id && $perfil !== null && $perfil !== Perfil::Admin) {
            $v->adicionarErro('perfil', 'Você não pode remover o próprio perfil de administrador.');
        }
        $v->lancarSeHouverErros();

        $this->usuarioRepository->atualizar($id, [
            'nome'   => (string) $nome,
            'email'  => (string) $email,
            'perfil' => $perfil->value,
            'ativo'  => $ativo,
        ]);
        if ($novaSenha !== '') {
            $this->usuarioRepository->atualizarSenha($id, password_hash($novaSenha, PASSWORD_DEFAULT));
        }

        return $this->buscar($id)->paraArrayPublico();
    }

    /**
     * @param string    $senha
     * @param Validator $v
     */
    private function validarSenha(string $senha, Validator $v): void
    {
        $tamanhoMinimo = Config::obter('senha.tamanho_minimo');
        if (mb_strlen($senha) < $tamanhoMinimo) {
            $v->adicionarErro('senha', "A senha precisa ter ao menos {$tamanhoMinimo} caracteres.");
        }
    }

    /**
     * @param int $id
     * @return Usuario
     * @throws NaoEncontradoException
     */
    private function buscar(int $id): Usuario
    {
        return $this->usuarioRepository->buscarPorId($id) ?? throw new NaoEncontradoException('Usuário não encontrado.');
    }
}
