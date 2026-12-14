<?php

declare(strict_types=1);

namespace App\Models;

use BackedEnum;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionProperty;

/**
 * Base das entidades: converte linhas do banco (snake_case) em objetos
 * tipados (camelCase) e vice-versa.
 *
 * As entidades declaram apenas propriedades públicas tipadas; a conversão de
 * tipos (int, float, bool, enum) é feita aqui a partir da declaração.
 */
abstract class Modelo
{
    /**
     * Cria a entidade a partir de uma linha do banco.
     *
     * @param array<string, mixed> $linha
     * @return static
     */
    public static function deLinha(array $linha): static
    {
        $reflexao = new ReflectionClass(static::class);
        $entidade = $reflexao->newInstanceWithoutConstructor();

        foreach ($reflexao->getProperties(ReflectionProperty::IS_PUBLIC) as $propriedade) {
            $coluna = self::paraSnake($propriedade->getName());
            if (!array_key_exists($coluna, $linha)) {
                continue;
            }
            $propriedade->setValue($entidade, self::converter($propriedade, $linha[$coluna]));
        }

        return $entidade;
    }

    /**
     * Entidade como array snake_case, pronto para JSON. Enums viram seu valor.
     *
     * @return array<string, mixed>
     */
    public function paraArray(): array
    {
        $dados = [];
        foreach ((new ReflectionClass($this))->getProperties(ReflectionProperty::IS_PUBLIC) as $propriedade) {
            if (!$propriedade->isInitialized($this)) {
                continue;
            }
            $valor = $propriedade->getValue($this);
            $dados[self::paraSnake($propriedade->getName())] = $valor instanceof BackedEnum ? $valor->value : $valor;
        }

        return $dados;
    }

    /**
     * @param ReflectionProperty $propriedade
     * @param mixed              $valor Valor vindo do banco.
     * @return mixed Valor no tipo declarado.
     */
    private static function converter(ReflectionProperty $propriedade, mixed $valor): mixed
    {
        $tipo = $propriedade->getType();
        if ($valor === null || !$tipo instanceof ReflectionNamedType) {
            return $valor;
        }

        $nomeTipo = $tipo->getName();

        return match (true) {
            $nomeTipo === 'int'    => (int) $valor,
            $nomeTipo === 'float'  => (float) $valor,
            $nomeTipo === 'bool'   => (bool) $valor,
            $nomeTipo === 'string' => (string) $valor,
            is_subclass_of($nomeTipo, BackedEnum::class) => $nomeTipo::from($valor),
            default => $valor,
        };
    }

    /**
     * @param string $nome Ex.: "dataHoraOcorrencia".
     * @return string Ex.: "data_hora_ocorrencia".
     */
    private static function paraSnake(string $nome): string
    {
        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $nome));
    }
}
