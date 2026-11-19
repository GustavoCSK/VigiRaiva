<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Perfis de acesso ao painel (spec, seção 9). A população não tem perfil.
 */
enum Perfil: string
{
    use EnumComRotulo;

    case Agente = 'agente';
    case Saude = 'saude';
    case Gestor = 'gestor';
    case Admin = 'admin';

    /**
     * @return string
     */
    public function rotulo(): string
    {
        return match ($this) {
            self::Agente => 'Agente de saúde animal',
            self::Saude  => 'Profissional de saúde',
            self::Gestor => 'Gestor',
            self::Admin  => 'Administrador',
        };
    }

    /**
     * Atalho para montar listas de permissão nas rotas.
     *
     * @param string ...$valores Ex.: 'agente', 'gestor'.
     * @return list<self>
     */
    public static function lista(string ...$valores): array
    {
        return array_map(static fn (string $valor): self => self::from($valor), $valores);
    }
}
