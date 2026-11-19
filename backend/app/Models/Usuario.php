<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Perfil;

/**
 * Usuário do painel (agente, saúde, gestor ou admin).
 */
final class Usuario extends Modelo
{
    public int $id;
    public string $nome;
    public string $email;
    public string $senhaHash;
    public Perfil $perfil;
    public bool $ativo;
    public string $criadoEm;
    public string $atualizadoEm;

    /**
     * Dados seguros para enviar ao frontend (sem o hash da senha).
     *
     * @return array<string, mixed>
     */
    public function paraArrayPublico(): array
    {
        $dados = $this->paraArray();
        unset($dados['senha_hash']);
        $dados['perfil_rotulo'] = $this->perfil->rotulo();

        return $dados;
    }
}
