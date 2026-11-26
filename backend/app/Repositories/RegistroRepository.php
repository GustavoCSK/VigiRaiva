<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\DataHora;
use App\Models\FiltroRegistro;
use App\Models\Registro;
use PDO;

/**
 * Acesso à tabela registro.
 */
final class RegistroRepository
{
    /** Colunas comuns às listagens, com nomes de bairro e status. */
    private const COLUNAS_LISTA = '
        r.id, r.protocolo, r.tipo, r.origem, r.data_hora_ocorrencia, r.porte, r.agressivo,
        r.latitude, r.longitude, r.bairro_id, b.nome AS bairro_nome,
        r.status_id, s.nome AS status_nome, s.cor AS status_cor,
        s.contabiliza_estatistica AS status_contabiliza, r.animal_id, r.criado_em';

    private const JUNCOES = '
        FROM registro r
        JOIN status s ON s.id = r.status_id
        LEFT JOIN bairro b ON b.id = r.bairro_id';

    /**
     * @param PDO $pdo
     */
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Insere o registro com um protocolo provisório; o definitivo depende do id
     * e é gravado em seguida por atualizarProtocolo().
     *
     * @param array<string, mixed> $dados Colunas já validadas (sem id e protocolo).
     * @return int Id criado.
     */
    public function inserir(array $dados): int
    {
        $agora = DataHora::agora();
        $consulta = $this->pdo->prepare(
            'INSERT INTO registro (
                protocolo, tipo, origem, latitude, longitude, bairro_id, data_hora_ocorrencia, porte,
                agressivo, condicao, em_grupo, quantidade_caes, referencia, status_id, criado_por_id,
                validado_em, criado_em, atualizado_em
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $consulta->execute([
            'tmp-' . bin2hex(random_bytes(8)),
            $dados['tipo'], $dados['origem'], $dados['latitude'], $dados['longitude'], $dados['bairro_id'],
            $dados['data_hora_ocorrencia'], $dados['porte'], (int) $dados['agressivo'], $dados['condicao'],
            (int) $dados['em_grupo'], $dados['quantidade_caes'], $dados['referencia'], $dados['status_id'],
            $dados['criado_por_id'], $dados['validado_em'], $agora, $agora,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param int    $id
     * @param string $protocolo
     */
    public function atualizarProtocolo(int $id, string $protocolo): void
    {
        $this->pdo->prepare('UPDATE registro SET protocolo = ? WHERE id = ?')->execute([$protocolo, $id]);
    }

    /**
     * @param int $id
     * @return Registro|null
     */
    public function buscarPorId(int $id): ?Registro
    {
        $consulta = $this->pdo->prepare('SELECT * FROM registro WHERE id = ?');
        $consulta->execute([$id]);
        $linha = $consulta->fetch();

        return $linha ? Registro::deLinha($linha) : null;
    }

    /**
     * Detalhe com nomes relacionados (bairro, status, autor, animal).
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function buscarDetalhe(int $id): ?array
    {
        $consulta = $this->pdo->prepare(
            'SELECT r.*, b.nome AS bairro_nome, s.nome AS status_nome, s.cor AS status_cor,
                    s.contabiliza_estatistica AS status_contabiliza, u.nome AS criado_por_nome,
                    a.apelido AS animal_apelido
             FROM registro r
             JOIN status s ON s.id = r.status_id
             LEFT JOIN bairro b ON b.id = r.bairro_id
             LEFT JOIN usuario u ON u.id = r.criado_por_id
             LEFT JOIN animal a ON a.id = r.animal_id
             WHERE r.id = ?'
        );
        $consulta->execute([$id]);
        $linha = $consulta->fetch();

        return $linha ?: null;
    }

    /**
     * Lista paginada, mais recentes primeiro.
     *
     * @param FiltroRegistro $filtro
     * @param int            $pagina    A partir de 1.
     * @param int            $porPagina
     * @return array{itens: list<array<string, mixed>>, total: int}
     */
    public function listar(FiltroRegistro $filtro, int $pagina, int $porPagina): array
    {
        [$where, $parametros] = FiltroRegistroSql::montar($filtro);

        $total = $this->pdo->prepare('SELECT COUNT(*) FROM registro r' . $where);
        $total->execute($parametros);

        $consulta = $this->pdo->prepare(
            'SELECT ' . self::COLUNAS_LISTA . self::JUNCOES . $where
            . ' ORDER BY r.data_hora_ocorrencia DESC, r.id DESC LIMIT ? OFFSET ?'
        );
        $consulta->execute([...$parametros, $porPagina, ($pagina - 1) * $porPagina]);

        return ['itens' => $consulta->fetchAll(), 'total' => (int) $total->fetchColumn()];
    }

    /**
     * Registros que têm ao menos uma foto, para a tela de fotos (juntar
     * denúncias repetidas do mesmo animal).
     *
     * @param FiltroRegistro $filtro
     * @param bool           $semAnimal Só registros ainda sem animal vinculado.
     * @param int            $pagina
     * @param int            $porPagina
     * @return array{itens: list<array<string, mixed>>, total: int}
     */
    public function listarComFotos(FiltroRegistro $filtro, bool $semAnimal, int $pagina, int $porPagina): array
    {
        [$where, $parametros] = FiltroRegistroSql::montar($filtro);
        $condicoes = ['EXISTS (SELECT 1 FROM registro_foto f WHERE f.registro_id = r.id)'];
        if ($semAnimal) {
            $condicoes[] = 'r.animal_id IS NULL';
        }
        $where .= ($where === '' ? ' WHERE ' : ' AND ') . implode(' AND ', $condicoes);

        $total = $this->pdo->prepare('SELECT COUNT(*) FROM registro r' . $where);
        $total->execute($parametros);

        $consulta = $this->pdo->prepare(
            'SELECT ' . self::COLUNAS_LISTA . ', r.condicao, r.referencia, a.apelido AS animal_apelido'
            . self::JUNCOES . ' LEFT JOIN animal a ON a.id = r.animal_id' . $where
            . ' ORDER BY r.data_hora_ocorrencia DESC, r.id DESC LIMIT ? OFFSET ?'
        );
        $consulta->execute([...$parametros, $porPagina, ($pagina - 1) * $porPagina]);

        return ['itens' => $consulta->fetchAll(), 'total' => (int) $total->fetchColumn()];
    }

    /**
     * Lista sem paginação e com poucas colunas, para o mapa.
     *
     * @param FiltroRegistro $filtro
     * @return list<array<string, mixed>>
     */
    public function listarParaMapa(FiltroRegistro $filtro): array
    {
        [$where, $parametros] = FiltroRegistroSql::montar($filtro);

        $consulta = $this->pdo->prepare(
            'SELECT r.id, r.protocolo, r.tipo, r.latitude, r.longitude, r.porte, r.data_hora_ocorrencia,
                    r.status_id, s.nome AS status_nome, s.cor AS status_cor,
                    s.contabiliza_estatistica AS status_contabiliza, b.nome AS bairro_nome'
            . self::JUNCOES . $where . ' ORDER BY r.data_hora_ocorrencia'
        );
        $consulta->execute($parametros);

        return $consulta->fetchAll();
    }

    /**
     * Registros vinculados a um animal.
     *
     * @param int $animalId
     * @return list<array<string, mixed>>
     */
    public function listarPorAnimal(int $animalId): array
    {
        $consulta = $this->pdo->prepare(
            'SELECT ' . self::COLUNAS_LISTA . self::JUNCOES
            . ' WHERE r.animal_id = ? ORDER BY r.data_hora_ocorrencia DESC'
        );
        $consulta->execute([$animalId]);

        return $consulta->fetchAll();
    }

    /**
     * Atualiza os dados básicos editáveis (protocolo e origem nunca mudam).
     *
     * @param int                  $id
     * @param array<string, mixed> $dados
     */
    public function atualizarDados(int $id, array $dados): void
    {
        $consulta = $this->pdo->prepare(
            'UPDATE registro SET tipo = ?, latitude = ?, longitude = ?, bairro_id = ?, data_hora_ocorrencia = ?,
                porte = ?, agressivo = ?, condicao = ?, em_grupo = ?, quantidade_caes = ?, referencia = ?,
                atualizado_em = ?
             WHERE id = ?'
        );
        $consulta->execute([
            $dados['tipo'], $dados['latitude'], $dados['longitude'], $dados['bairro_id'],
            $dados['data_hora_ocorrencia'], $dados['porte'], (int) $dados['agressivo'], $dados['condicao'],
            (int) $dados['em_grupo'], $dados['quantidade_caes'], $dados['referencia'], DataHora::agora(), $id,
        ]);
    }

    /**
     * @param int         $id
     * @param int         $statusId
     * @param string|null $validadoEm Mantém o valor atual quando null.
     */
    public function atualizarStatus(int $id, int $statusId, ?string $validadoEm): void
    {
        $consulta = $this->pdo->prepare(
            'UPDATE registro SET status_id = ?, validado_em = COALESCE(validado_em, ?), atualizado_em = ? WHERE id = ?'
        );
        $consulta->execute([$statusId, $validadoEm, DataHora::agora(), $id]);
    }

    /**
     * @param int      $id
     * @param int|null $animalId null desfaz o vínculo.
     */
    public function atualizarAnimal(int $id, ?int $animalId): void
    {
        $consulta = $this->pdo->prepare('UPDATE registro SET animal_id = ?, atualizado_em = ? WHERE id = ?');
        $consulta->execute([$animalId, DataHora::agora(), $id]);
    }

    /**
     * Coordenadas de todos os registros (para recalcular bairros).
     *
     * @return list<array{id: int, latitude: float, longitude: float, bairro_id: ?int}>
     */
    public function listarCoordenadas(): array
    {
        return $this->pdo->query('SELECT id, latitude, longitude, bairro_id FROM registro')->fetchAll();
    }

    /**
     * @param int      $id
     * @param int|null $bairroId
     */
    public function atualizarBairro(int $id, ?int $bairroId): void
    {
        $this->pdo->prepare('UPDATE registro SET bairro_id = ? WHERE id = ?')->execute([$bairroId, $id]);
    }

    /**
     * @param int $id
     */
    public function excluir(int $id): void
    {
        $this->pdo->prepare('DELETE FROM registro WHERE id = ?')->execute([$id]);
    }
}
