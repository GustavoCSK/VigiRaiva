<?php
declare(strict_types=1);
namespace VigiRaiva\Services;

use PDO;
use VigiRaiva\Support\ApiError;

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
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return $this->session();
    }

    public function session(): array
    {
        $id = (int) ($_SESSION['user_id'] ?? 0);
        $stmt = $this->db->prepare('SELECT id,usuario,permissoes,perfil FROM usuarios WHERE id=? AND ativo=1');
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            throw new ApiError(401, 'UNAUTHENTICATED', 'Faça login para continuar');
        }
        $legacy = json_decode($user['permissoes']);
        $legacy = is_array($legacy) && array_is_list($legacy) ? $legacy : [];
        $legacy = array_values(array_intersect(['atendimento', 'unificacao', 'exportacao', 'dados_pessoais'], array_filter($legacy, 'is_string')));
        $permissions = match ($user['perfil']) {
            'agente' => ['atendimento', 'unificacao', 'exportacao', 'dados_pessoais', 'contato_consultar'],
            'gestor' => ['atendimento', 'unificacao', 'exportacao', 'dados_pessoais', 'contato_consultar', 'dados_pessoais_exportar', 'unificacao_corrigir'],
            'administrador' => ['atendimento', 'unificacao', 'exportacao', 'dados_pessoais', 'contato_consultar', 'dados_pessoais_exportar', 'unificacao_corrigir', 'usuarios_administrar'],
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

    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }
}
