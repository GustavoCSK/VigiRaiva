<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Bairro;
use PDO;

/**
 * Acesso à tabela bairro.
 */
final class BairroRepository
{
    /**
     * @param PDO $pdo
     */
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Lista resumida (id e nome) para filtros e seleção.
     *
     * @return list<array{id: int, nome: string}>
     */
    public function listarNomes(): array
    {
        return $this->pdo->query('SELECT id, nome FROM bairro ORDER BY nome')->fetchAll();
    }

    /**
     * Lista completa, com geometria.
     *
     * @return list<Bairro>
     */
    public function listarComGeometria(): array
    {
        $linhas = $this->pdo->query('SELECT * FROM bairro ORDER BY nome')->fetchAll();

        return array_map(static fn (array $linha): Bairro => Bairro::deLinha($linha), $linhas);
    }

    /**
     * Bairros cuja caixa limite contém o ponto (pré-filtro do ponto-em-polígono).
     *
     * @param float $latitude
     * @param float $longitude
     * @return list<Bairro>
     */
    public function listarCandidatos(float $latitude, float $longitude): array
    {
        $consulta = $this->pdo->prepare(
            'SELECT * FROM bairro WHERE ? BETWEEN min_lat AND max_lat AND ? BETWEEN min_lng AND max_lng'
        );
        $consulta->execute([$latitude, $longitude]);

        return array_map(static fn (array $linha): Bairro => Bairro::deLinha($linha), $consulta->fetchAll());
    }

    /**
     * @param int $id
     * @return bool
     */
    public function existe(int $id): bool
    {
        $consulta = $this->pdo->prepare('SELECT 1 FROM bairro WHERE id = ?');
        $consulta->execute([$id]);

        return (bool) $consulta->fetchColumn();
    }

    /**
     * Insere ou atualiza um bairro pelo nome.
     *
     * @param string                                                         $nome
     * @param string                                                         $geojson Geometria em JSON.
     * @param array{min_lat: float, max_lat: float, min_lng: float, max_lng: float} $caixa
     */
    public function salvarPorNome(string $nome, string $geojson, array $caixa): void
    {
        $consulta = $this->pdo->prepare(
            'INSERT INTO bairro (nome, geojson, min_lat, max_lat, min_lng, max_lng) VALUES (?, ?, ?, ?, ?, ?)
             ON CONFLICT(nome) DO UPDATE SET geojson = excluded.geojson, min_lat = excluded.min_lat,
                 max_lat = excluded.max_lat, min_lng = excluded.min_lng, max_lng = excluded.max_lng'
        );
        $consulta->execute([$nome, $geojson, $caixa['min_lat'], $caixa['max_lat'], $caixa['min_lng'], $caixa['max_lng']]);
    }
}
