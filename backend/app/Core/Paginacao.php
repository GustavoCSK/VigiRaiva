<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Leitura dos parâmetros ?pagina e ?por_pagina e montagem dos metadados.
 */
final class Paginacao
{
    /**
     * @param int $pagina    A partir de 1.
     * @param int $porPagina Limitado por paginacao.maximo.
     */
    private function __construct(public readonly int $pagina, public readonly int $porPagina)
    {
    }

    /**
     * @param array<string, mixed> $query
     * @return self
     */
    public static function deQuery(array $query): self
    {
        $padrao = Config::obter('paginacao.padrao');
        $maximo = Config::obter('paginacao.maximo');

        $pagina = max(1, (int) ($query['pagina'] ?? 1));
        $porPagina = (int) ($query['por_pagina'] ?? $padrao);
        $porPagina = $porPagina < 1 ? $padrao : min($porPagina, $maximo);

        return new self($pagina, $porPagina);
    }

    /**
     * @param int $total Total de itens sem paginação.
     * @return array{pagina: int, por_pagina: int, total: int}
     */
    public function metadados(int $total): array
    {
        return ['pagina' => $this->pagina, 'por_pagina' => $this->porPagina, 'total' => $total];
    }
}
