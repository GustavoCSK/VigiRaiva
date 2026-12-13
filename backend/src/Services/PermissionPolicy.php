<?php
declare(strict_types=1);
namespace VigiRaiva\Services;

/** Effective permissions for an active user; named profiles override old grants. */
final class PermissionPolicy
{
    public static function forUser(array $user): array
    {
        $legacy = json_decode($user['permissoes'] ?? '[]');
        $legacy = is_array($legacy) && array_is_list($legacy) ? $legacy : [];
        $legacy = array_values(array_intersect(
            ['atendimento', 'unificacao', 'exportacao', 'dados_pessoais'],
            array_filter($legacy, 'is_string')
        ));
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
        return $permissions;
    }
}
