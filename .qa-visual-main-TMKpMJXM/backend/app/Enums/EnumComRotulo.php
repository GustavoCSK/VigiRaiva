<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Comportamento comum aos enums de domínio: rótulo legível e lista de opções
 * para o frontend montar os formulários (GET /api/opcoes).
 */
trait EnumComRotulo
{
    /**
     * Texto exibido ao usuário.
     *
     * @return string
     */
    abstract public function rotulo(): string;

    /**
     * Lista de opções no formato [{valor, rotulo}].
     *
     * @return list<array{valor: string, rotulo: string}>
     */
    public static function opcoes(): array
    {
        return array_map(
            static fn (self $caso): array => ['valor' => $caso->value, 'rotulo' => $caso->rotulo()],
            self::cases()
        );
    }

    /**
     * Valores aceitos, ex.: ['pequeno', 'medio', 'grande'].
     *
     * @return list<string>
     */
    public static function valores(): array
    {
        return array_map(static fn (self $caso): string => $caso->value, self::cases());
    }

    /**
     * Rótulo a partir do valor gravado no banco; devolve "" para null.
     *
     * @param string|null $valor
     * @return string
     */
    public static function rotuloDe(?string $valor): string
    {
        return $valor === null ? '' : (self::tryFrom($valor)?->rotulo() ?? $valor);
    }
}
