<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\DataHora;
use App\Models\Usuario;
use PDO;

/**
 * Acesso à tabela usuario.
 */
final class UsuarioRepository
{
    /**
     * @param PDO $pdo
     */
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param int $id
     * @return Usuario|null
     */
    public function buscarPorId(int $id): ?Usuario
    {
        $consulta = $this->pdo->prepare('SELECT * FROM usuario WHERE id = ?');
        $consulta->execute([$id]);
        $linha = $consulta->fetch();

        return $linha ? Usuario::deLinha($linha) : null;
    }

    /**
     * @param string $email Já em minúsculas.
     * @return Usuario|null
     */
    public function buscarPorEmail(string $email): ?Usuario
    {
        $consulta = $this->pdo->prepare('SELECT * FROM usuario WHERE email = ?');
        $consulta->execute([$email]);
        $linha = $consulta->fetch();

        return $linha ? Usuario::deLinha($linha) : null;
    }

    /**
     * @return list<Usuario> Ordenados por nome.
     */
    public function listar(): array
    {
        $linhas = $this->pdo->query('SELECT * FROM usuario ORDER BY ativo DESC, nome')->fetchAll();

        return array_map(static fn (array $linha): Usuario => Usuario::deLinha($linha), $linhas);
    }

    /**
     * @param array{nome: string, email: string, senha_hash: string, perfil: string} $dados
     * @return int Id criado.
     */
    public function inserir(array $dados): int
    {
        $agora = DataHora::agora();
        $consulta = $this->pdo->prepare(
            'INSERT INTO usuario (nome, email, senha_hash, perfil, ativo, criado_em, atualizado_em)
             VALUES (?, ?, ?, ?, 1, ?, ?)'
        );
        $consulta->execute([$dados['nome'], $dados['email'], $dados['senha_hash'], $dados['perfil'], $agora, $agora]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param int                                                         $id
     * @param array{nome: string, email: string, perfil: string, ativo: bool} $dados
     */
    public function atualizar(int $id, array $dados): void
    {
        $consulta = $this->pdo->prepare(
            'UPDATE usuario SET nome = ?, email = ?, perfil = ?, ativo = ?, atualizado_em = ? WHERE id = ?'
        );
        $consulta->execute([$dados['nome'], $dados['email'], $dados['perfil'], (int) $dados['ativo'], DataHora::agora(), $id]);
    }

    /**
     * @param int    $id
     * @param string $senhaHash Resultado de password_hash().
     */
    public function atualizarSenha(int $id, string $senhaHash): void
    {
        $consulta = $this->pdo->prepare('UPDATE usuario SET senha_hash = ?, atualizado_em = ? WHERE id = ?');
        $consulta->execute([$senhaHash, DataHora::agora(), $id]);
    }

    /**
     * @param string   $email
     * @param int|null $ignorarId Id do próprio usuário em edições.
     * @return bool
     */
    public function emailEmUso(string $email, ?int $ignorarId = null): bool
    {
        $consulta = $this->pdo->prepare('SELECT 1 FROM usuario WHERE email = ? AND id != ?');
        $consulta->execute([$email, $ignorarId ?? 0]);

        return (bool) $consulta->fetchColumn();
    }
}
