<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Acesso somente leitura à configuração de backend/config/config.php.
 */
final class Config
{
    /** @var array<string, mixed> */
    private static array $valores = [];

    /**
     * Carrega o arquivo de configuração. Chamado uma única vez no bootstrap.
     *
     * @param string $arquivo Caminho absoluto do config.php.
     */
    public static function carregar(string $arquivo): void
    {
        self::$valores = require $arquivo;
    }

    /**
     * Lê um valor usando notação de ponto, ex.: "fotos.max_por_registro".
     *
     * @param string $chave Chave em notação de ponto.
     * @return mixed Valor configurado.
     * @throws RuntimeException Quando a chave não existe (erro de programação).
     */
    public static function obter(string $chave): mixed
    {
        $valor = self::$valores;

        foreach (explode('.', $chave) as $parte) {
            if (!is_array($valor) || !array_key_exists($parte, $valor)) {
                throw new RuntimeException("Configuração inexistente: {$chave}");
            }
            $valor = $valor[$parte];
        }

        return $valor;
    }

    /**
     * Indica se a aplicação está em produção.
     *
     * @return bool
     */
    public static function emProducao(): bool
    {
        return self::obter('ambiente') === 'producao';
    }
}
