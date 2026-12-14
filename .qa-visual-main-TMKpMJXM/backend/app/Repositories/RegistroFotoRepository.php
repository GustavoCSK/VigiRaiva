<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\DataHora;
use App\Models\RegistroFoto;
use PDO;

/**
 * Acesso à tabela registro_foto.
 */
final class RegistroFotoRepository
{
    /**
     * @param PDO $pdo
     */
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param int    $registroId
     * @param int    $numero
     * @param string $caminho      Relativo a backend/.
     * @param int    $tamanhoBytes
     * @param int    $largura
     * @param int    $altura
     * @return int Id criado.
     */
    public function inserir(int $registroId, int $numero, string $caminho, int $tamanhoBytes, int $largura, int $altura): int
    {
        $consulta = $this->pdo->prepare(
            'INSERT INTO registro_foto (registro_id, numero, caminho, tamanho_bytes, largura, altura, criado_em)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $consulta->execute([$registroId, $numero, $caminho, $tamanhoBytes, $largura, $altura, DataHora::agora()]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param int $id
     * @return RegistroFoto|null
     */
    public function buscarPorId(int $id): ?RegistroFoto
    {
        $consulta = $this->pdo->prepare('SELECT * FROM registro_foto WHERE id = ?');
        $consulta->execute([$id]);
        $linha = $consulta->fetch();

        return $linha ? RegistroFoto::deLinha($linha) : null;
    }

    /**
     * @param int $registroId
     * @return list<RegistroFoto> Em ordem de número.
     */
    public function listarPorRegistro(int $registroId): array
    {
        $consulta = $this->pdo->prepare('SELECT * FROM registro_foto WHERE registro_id = ? ORDER BY numero');
        $consulta->execute([$registroId]);

        return array_map(static fn (array $linha): RegistroFoto => RegistroFoto::deLinha($linha), $consulta->fetchAll());
    }

    /**
     * Fotos de vários registros numa só consulta.
     *
     * @param list<int> $registroIds
     * @return array<int, list<array{id: int, numero: int}>> Por id do registro, em ordem de número.
     */
    public function listarPorRegistros(array $registroIds): array
    {
        if ($registroIds === []) {
            return [];
        }
        $marcadores = implode(',', array_fill(0, count($registroIds), '?'));
        $consulta = $this->pdo->prepare(
            "SELECT id, numero, registro_id FROM registro_foto WHERE registro_id IN ({$marcadores}) ORDER BY registro_id, numero"
        );
        $consulta->execute(array_values($registroIds));

        $porRegistro = [];
        foreach ($consulta->fetchAll() as $linha) {
            $porRegistro[(int) $linha['registro_id']][] = ['id' => (int) $linha['id'], 'numero' => (int) $linha['numero']];
        }

        return $porRegistro;
    }

    /**
     * Fotos de todos os registros vinculados a um animal.
     *
     * @param int $animalId
     * @return list<array<string, mixed>> Com o protocolo do registro.
     */
    public function listarPorAnimal(int $animalId): array
    {
        $consulta = $this->pdo->prepare(
            'SELECT f.id, f.numero, f.registro_id, r.protocolo
             FROM registro_foto f JOIN registro r ON r.id = f.registro_id
             WHERE r.animal_id = ? ORDER BY r.data_hora_ocorrencia DESC, f.numero'
        );
        $consulta->execute([$animalId]);

        return $consulta->fetchAll();
    }

    /**
     * Reserva números de foto para um registro usando o contador
     * registro.ultima_foto_numero. Por ser um contador (e não MAX(numero)),
     * números de fotos excluídas não são reaproveitados.
     * Deve ser chamado dentro de transação.
     *
     * @param int $registroId
     * @param int $quantidade
     * @return int Primeiro número reservado.
     */
    public function reservarNumeros(int $registroId, int $quantidade): int
    {
        $this->pdo->prepare('UPDATE registro SET ultima_foto_numero = ultima_foto_numero + ? WHERE id = ?')
            ->execute([$quantidade, $registroId]);

        $consulta = $this->pdo->prepare('SELECT ultima_foto_numero FROM registro WHERE id = ?');
        $consulta->execute([$registroId]);

        return (int) $consulta->fetchColumn() - $quantidade + 1;
    }

    /**
     * @param int $registroId
     * @return int
     */
    public function contarPorRegistro(int $registroId): int
    {
        $consulta = $this->pdo->prepare('SELECT COUNT(*) FROM registro_foto WHERE registro_id = ?');
        $consulta->execute([$registroId]);

        return (int) $consulta->fetchColumn();
    }

    /**
     * @param int $id
     */
    public function excluir(int $id): void
    {
        $this->pdo->prepare('DELETE FROM registro_foto WHERE id = ?')->execute([$id]);
    }
}
