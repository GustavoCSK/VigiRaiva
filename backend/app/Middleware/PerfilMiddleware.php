<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Exceptions\ProibidoException;
use App\Core\Request;
use App\Enums\Perfil;

/**
 * Verifica se o perfil do usuário logado está entre os permitidos na rota
 * (matriz de permissões, spec seção 9).
 */
final class PerfilMiddleware
{
    /**
     * @param list<Perfil> $perfisPermitidos
     */
    public function __construct(private readonly array $perfisPermitidos)
    {
    }

    /**
     * @param Request $request Requisição já autenticada.
     * @throws ProibidoException
     */
    public function processar(Request $request): void
    {
        if ($request->usuario === null || !in_array($request->usuario->perfil, $this->perfisPermitidos, true)) {
            throw new ProibidoException();
        }
    }
}
