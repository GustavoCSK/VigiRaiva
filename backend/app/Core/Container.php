<?php

declare(strict_types=1);

namespace App\Core;

use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;

/**
 * Contêiner de injeção de dependências por autowiring.
 *
 * Resolve as dependências do construtor pelo tipo declarado e mantém uma
 * única instância por classe durante a requisição.
 */
final class Container
{
    /** @var array<string, object> */
    private array $instancias = [];

    /** @var array<string, callable(Container): object> */
    private array $fabricas = [];

    /**
     * Define como criar um serviço que não pode ser montado automaticamente.
     *
     * @param string                       $id      Nome da classe.
     * @param callable(Container): object  $fabrica Função que cria a instância.
     */
    public function definir(string $id, callable $fabrica): void
    {
        $this->fabricas[$id] = $fabrica;
    }

    /**
     * Obtém (ou cria) a instância de uma classe.
     *
     * @template T of object
     * @param class-string<T> $id Nome da classe.
     * @return T
     */
    public function obter(string $id): object
    {
        if (!isset($this->instancias[$id])) {
            $this->instancias[$id] = isset($this->fabricas[$id])
                ? ($this->fabricas[$id])($this)
                : $this->construir($id);
        }

        return $this->instancias[$id];
    }

    /**
     * Instancia a classe resolvendo cada parâmetro do construtor.
     *
     * @param string $classe
     * @return object
     * @throws RuntimeException Quando um parâmetro não tem tipo de classe.
     */
    private function construir(string $classe): object
    {
        $reflexao = new ReflectionClass($classe);
        $construtor = $reflexao->getConstructor();

        if ($construtor === null) {
            return new $classe();
        }

        $argumentos = [];
        foreach ($construtor->getParameters() as $parametro) {
            $tipo = $parametro->getType();
            if (!$tipo instanceof ReflectionNamedType || $tipo->isBuiltin()) {
                throw new RuntimeException(
                    "Não é possível resolver o parâmetro \${$parametro->getName()} de {$classe}"
                );
            }
            $argumentos[] = $this->obter($tipo->getName());
        }

        return $reflexao->newInstanceArgs($argumentos);
    }
}
