<?php
declare(strict_types=1);
namespace VigiRaiva\Services;

use PDO;
use VigiRaiva\Support\ApiError;
use VigiRaiva\Support\PasswordPolicy;

final class AuthService
{
    public function __construct(private PDO $db)
    {
    }

    public function login(string $username, string $password): array
    {
        $stmt = $this->db->prepare('SELECT * FROM usuarios WHERE usuario=? AND ativo=1');
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user || !password_verify($password, $user['senha_hash'])) {
            throw new ApiError(401, 'INVALID_CREDENTIALS', 'Usuário ou senha inválidos');
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['credential_version'] = (int) $user['credencial_versao'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return $this->session();
    }

    public function session(): array
    {
        $id = (int) ($_SESSION['user_id'] ?? 0);
        $stmt = $this->db->prepare('SELECT id,usuario,permissoes,perfil,credencial_versao FROM usuarios WHERE id=? AND ativo=1');
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }
            throw new ApiError(401, 'UNAUTHENTICATED', 'Faça login para continuar');
        }
        if ((int) ($_SESSION['credential_version'] ?? 1) !== (int) $user['credencial_versao']) {
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }
            throw new ApiError(401, 'UNAUTHENTICATED', 'Faça login para continuar');
        }
        $legacy = json_decode($user['permissoes']);
        $legacy = is_array($legacy) && array_is_list($legacy) ? $legacy : [];
        $legacy = array_values(array_intersect(['atendimento', 'unificacao', 'exportacao', 'dados_pessoais'], array_filter($legacy, 'is_string')));
        $permissions = match ($user['perfil']) {
            'agente' => ['atendimento', 'unificacao', 'exportacao', 'dados_pessoais', 'contato_consultar'],
            'gestor' => ['atendimento', 'unificacao', 'exportacao', 'dados_pessoais', 'contato_consultar', 'dados_pessoais_exportar', 'unificacao_corrigir', 'status_gerenciar'],
            'administrador' => ['atendimento', 'unificacao', 'exportacao', 'dados_pessoais', 'contato_consultar', 'dados_pessoais_exportar', 'unificacao_corrigir', 'usuarios_administrar', 'status_gerenciar'],
            null => $legacy,
            default => [],
        };
        if ($user['perfil'] === null) {
            if (in_array('dados_pessoais', $legacy, true)) {
                $permissions[] = 'contato_consultar';
                if (in_array('exportacao', $legacy, true)) {
                    $permissions[] = 'dados_pessoais_exportar';
                }
            }
            if (in_array('unificacao', $legacy, true)) {
                $permissions[] = 'unificacao_corrigir';
            }
        }
        return ['usuario' => ['id' => (int) $user['id'], 'usuario' => $user['usuario'], 'permissoes' => $permissions, 'perfil' => $user['perfil']], 'csrf_token' => $_SESSION['csrf'] ?? ''];
    }

    public function requirePermission(string $permission): int
    {
        $session = $this->session();
        if (!in_array($permission, $session['usuario']['permissoes'], true)) {
            throw new ApiError(403, 'FORBIDDEN', 'Sem permissão');
        }
        return $session['usuario']['id'];
    }

    public function checkCsrf(?string $token): void
    {
        if (!$token || !hash_equals((string) ($_SESSION['csrf'] ?? ''), $token)) {
            throw new ApiError(403, 'CSRF_INVALID', 'Token de sessão inválido');
        }
    }

    public function changeOwnPassword(int $userId, array $input): array
    {
        if (count($input) !== 2 || array_diff(array_keys($input), ['senha_atual', 'nova_senha'])
            || !PasswordPolicy::isWellFormed($input['senha_atual'] ?? null)
            || !PasswordPolicy::isAcceptable($input['nova_senha'] ?? null)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'A nova senha deve ter entre 12 e 72 bytes');
        }
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $stmt = $this->db->prepare('SELECT senha_hash,credencial_versao FROM usuarios WHERE id=? AND ativo=1');
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$user || !password_verify($input['senha_atual'], $user['senha_hash'])) {
                throw new ApiError(422, 'VALIDATION_ERROR', 'A senha atual está incorreta', ['senha_atual' => 'Verifique a senha atual']);
            }
            $newVersion = (int) $user['credencial_versao'] + 1;
            $this->db->prepare('UPDATE usuarios SET senha_hash=?,credencial_versao=? WHERE id=? AND credencial_versao=?')
                ->execute([password_hash($input['nova_senha'], PASSWORD_DEFAULT), $newVersion, $userId, $user['credencial_versao']]);
            $this->db->prepare('INSERT INTO auditoria (autor_id,acao,entidade,entidade_id,data,detalhes) VALUES (?,?,?,?,?,?)')
                ->execute([$userId, 'senha_alterada', 'usuario', $userId, \VigiRaiva\Support\Clock::now(), '{}']);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        $_SESSION['credential_version'] = $newVersion;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return $this->session();
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }
}
