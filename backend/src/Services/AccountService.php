<?php
declare(strict_types=1);
namespace VigiRaiva\Services;

use PDO;
use PDOException;
use VigiRaiva\Support\ApiError;
use VigiRaiva\Support\PasswordPolicy;

final class AccountService
{
    private const ROLES = ['agente', 'gestor', 'administrador'];

    public function __construct(private PDO $db)
    {
    }

    public function list(): array
    {
        $rows = $this->db->query('SELECT id,usuario,perfil,ativo FROM usuarios ORDER BY ativo DESC,usuario COLLATE NOCASE,id')->fetchAll(PDO::FETCH_ASSOC);
        return ['items' => array_map($this->publicAccount(...), $rows)];
    }

    public function create(array $input, int $actor): array
    {
        if (array_diff(array_keys($input), ['usuario', 'senha', 'perfil']) || count($input) !== 3) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Informe usuário, senha e perfil válidos');
        }
        $username = $this->username($input['usuario'] ?? null);
        $password = $this->password($input['senha'] ?? null);
        $role = $this->role($input['perfil'] ?? null);
        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT INTO usuarios (usuario,senha_hash,perfil) VALUES (?,?,?)')
                ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role]);
            $id = (int) $this->db->lastInsertId();
            $this->audit($actor, 'conta_criada', $id, ['perfil' => $role, 'ativo' => true]);
            $this->db->commit();
        } catch (PDOException $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if (str_contains(strtolower($error->getMessage()), 'unique')) {
                throw new ApiError(422, 'VALIDATION_ERROR', 'Já existe uma conta com este usuário');
            }
            throw $error;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
        return ['usuario' => $this->find($id)];
    }

    public function update(int $id, array $input, int $actor): array
    {
        if (!$input || array_diff(array_keys($input), ['perfil', 'ativo'])) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Informe um perfil ou situação válidos');
        }
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $stmt = $this->db->prepare('SELECT id,perfil,ativo FROM usuarios WHERE id=?');
            $stmt->execute([$id]);
            $current = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$current) {
                throw new ApiError(404, 'NOT_FOUND', 'Usuário não encontrado');
            }
            $role = array_key_exists('perfil', $input) ? $this->role($input['perfil']) : $current['perfil'];
            $active = (int) $current['ativo'] === 1;
            if (array_key_exists('ativo', $input)) {
                if (!is_bool($input['ativo'])) {
                    throw new ApiError(422, 'VALIDATION_ERROR', 'Situação inválida', ['ativo' => 'Use verdadeiro ou falso']);
                }
                $active = $input['ativo'];
            }
            if ($id === $actor && ($role !== 'administrador' || !$active)) {
                throw new ApiError(422, 'VALIDATION_ERROR', 'Não é permitido remover o próprio acesso administrativo');
            }
            $admins = (int) $this->db->query("SELECT COUNT(*) FROM usuarios WHERE perfil='administrador' AND ativo=1")->fetchColumn();
            $wasAdmin = $current['perfil'] === 'administrador' && (int) $current['ativo'] === 1;
            if ($wasAdmin && (!$active || $role !== 'administrador') && $admins <= 1) {
                throw new ApiError(422, 'VALIDATION_ERROR', 'Mantenha pelo menos um administrador ativo');
            }
            $stmt = $this->db->prepare('UPDATE usuarios SET perfil=?,ativo=?,credencial_versao=credencial_versao+? WHERE id=?');
            $stmt->execute([$role, $active ? 1 : 0, $active ? 0 : ((int) $current['ativo'] === 1 ? 1 : 0), $id]);
            $this->audit($actor, 'conta_atualizada', $id, ['perfil' => $role, 'ativo' => $active]);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
        return ['usuario' => $this->find($id)];
    }

    public function resetPassword(int $id, array $input, int $actor): array
    {
        if (count($input) !== 1 || array_diff(array_keys($input), ['nova_senha'])) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Informe uma nova senha');
        }
        $password = $this->password($input['nova_senha']);
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            if (!$this->exists($id)) {
                throw new ApiError(404, 'NOT_FOUND', 'Usuário não encontrado');
            }
            $this->db->prepare('UPDATE usuarios SET senha_hash=?,credencial_versao=credencial_versao+1 WHERE id=?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            $this->audit($actor, 'senha_redefinida', $id, []);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
        return ['usuario' => $this->find($id)];
    }

    private function username(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/^[A-Za-z0-9._-]{3,64}\z/', $value)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Usuário inválido', ['usuario' => 'Use de 3 a 64 letras, números, ponto, hífen ou sublinhado']);
        }
        return $value;
    }

    private function password(mixed $value): string
    {
        if (!PasswordPolicy::isAcceptable($value)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Senha inválida', ['senha' => 'Use de 12 a 72 bytes']);
        }
        return $value;
    }

    private function role(mixed $value): ?string
    {
        if (!is_string($value) || !in_array($value, self::ROLES, true)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Perfil inválido', ['perfil' => 'Escolha um perfil permitido']);
        }
        return $value;
    }

    private function find(int $id): array
    {
        $stmt = $this->db->prepare('SELECT id,usuario,perfil,ativo FROM usuarios WHERE id=?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new ApiError(404, 'NOT_FOUND', 'Usuário não encontrado');
        }
        return $this->publicAccount($row);
    }

    private function exists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM usuarios WHERE id=?');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    private function publicAccount(array $row): array
    {
        return ['id' => (int) $row['id'], 'usuario' => $row['usuario'], 'perfil' => $row['perfil'], 'ativo' => (bool) $row['ativo']];
    }

    private function audit(int $actor, string $action, int $id, array $details): void
    {
        $this->db->prepare('INSERT INTO auditoria (autor_id,acao,entidade,entidade_id,data,detalhes) VALUES (?,?,?,?,?,?)')
            ->execute([$actor, $action, 'usuario', $id, \VigiRaiva\Support\Clock::now(), json_encode((object) $details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    }
}
