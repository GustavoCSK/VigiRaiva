<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\DataHora;
use App\Models\Animal;
use PDO;

/**
 * Acesso à tabela animal.
 */
final class AnimalRepository
{
    /** Filtros aceitos na listagem: nome do parâmetro => coluna. */
    private const FILTROS_IGUALDADE = [
        'porte'      => 'a.porte',
        'matilha_id' => 'a.matilha_id',
        'vacinado'   => 'a.vacinado',
        'castrado'   => 'a.castrado',
        'recolhido'  => 'a.recolhido',
    ];

    /**
     * @param PDO $pdo
     */
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array<string, mixed> $filtros Valores já validados; "busca" procura no apelido ou id.
     * @param int                  $pagina
     * @param int                  $porPagina
     * @return array{itens: list<array<string, mixed>>, total: int}
     */
    public function listar(array $filtros, int $pagina, int $porPagina): array
    {
        $condicoes = [];
        $parametros = [];
        foreach (self::FILTROS_IGUALDADE as $chave => $coluna) {
            if (isset($filtros[$chave])) {
                $condicoes[] = "{$coluna} = ?";
                $parametros[] = $filtros[$chave];
            }
        }
        if (isset($filtros['busca'])) {
            $condicoes[] = '(a.apelido LIKE ? OR a.id = ?)';
            $parametros[] = '%' . $filtros['busca'] . '%';
            $parametros[] = (int) $filtros['busca'];
        }
        $where = $condicoes === [] ? '' : ' WHERE ' . implode(' AND ', $condicoes);

        $total = $this->pdo->prepare('SELECT COUNT(*) FROM animal a' . $where);
        $total->execute($parametros);

        $consulta = $this->pdo->prepare(
            'SELECT a.*, m.nome AS matilha_nome,
                    (SELECT COUNT(*) FROM registro r WHERE r.animal_id = a.id) AS quantidade_registros
             FROM animal a LEFT JOIN matilha m ON m.id = a.matilha_id'
            . $where . ' ORDER BY a.atualizado_em DESC, a.id DESC LIMIT ? OFFSET ?'
        );
        $consulta->execute([...$parametros, $porPagina, ($pagina - 1) * $porPagina]);

        return ['itens' => $consulta->fetchAll(), 'total' => (int) $total->fetchColumn()];
    }

    /**
     * @param int $id
     * @return Animal|null
     */
    public function buscarPorId(int $id): ?Animal
    {
        $consulta = $this->pdo->prepare('SELECT * FROM animal WHERE id = ?');
        $consulta->execute([$id]);
        $linha = $consulta->fetch();

        return $linha ? Animal::deLinha($linha) : null;
    }

    /**
     * @param int $id
     * @return array<string, mixed>|null Com o nome da matilha.
     */
    public function buscarDetalhe(int $id): ?array
    {
        $consulta = $this->pdo->prepare(
            'SELECT a.*, m.nome AS matilha_nome, u.nome AS criado_por_nome
             FROM animal a
             LEFT JOIN matilha m ON m.id = a.matilha_id
             JOIN usuario u ON u.id = a.criado_por_id
             WHERE a.id = ?'
        );
        $consulta->execute([$id]);
        $linha = $consulta->fetch();

        return $linha ?: null;
    }

    /**
     * @param array<string, mixed> $dados Colunas validadas + criado_por_id.
     * @return int Id criado.
     */
    public function inserir(array $dados): int
    {
        $agora = DataHora::agora();
        $consulta = $this->pdo->prepare(
            'INSERT INTO animal (apelido, porte, condicao, agressivo, vacinado, castrado, recolhido, matilha_id,
                                 observacoes, criado_por_id, criado_em, atualizado_em)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $consulta->execute([
            $dados['apelido'], $dados['porte'], $dados['condicao'], (int) $dados['agressivo'], $dados['vacinado'],
            $dados['castrado'], $dados['recolhido'], $dados['matilha_id'], $dados['observacoes'],
            $dados['criado_por_id'], $agora, $agora,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param int                  $id
     * @param array<string, mixed> $dados Colunas validadas.
     */
    public function atualizar(int $id, array $dados): void
    {
        $consulta = $this->pdo->prepare(
            'UPDATE animal SET apelido = ?, porte = ?, condicao = ?, agressivo = ?, vacinado = ?, castrado = ?,
                recolhido = ?, matilha_id = ?, observacoes = ?, atualizado_em = ?
             WHERE id = ?'
        );
        $consulta->execute([
            $dados['apelido'], $dados['porte'], $dados['condicao'], (int) $dados['agressivo'], $dados['vacinado'],
            $dados['castrado'], $dados['recolhido'], $dados['matilha_id'], $dados['observacoes'],
            DataHora::agora(), $id,
        ]);
    }

    /**
     * Atualiza a situação atual de vacinação e castração (RN10).
     *
     * @param int    $id
     * @param string $vacinado
     * @param string $castrado
     */
    public function atualizarProcedimentos(int $id, string $vacinado, string $castrado): void
    {
        $consulta = $this->pdo->prepare('UPDATE animal SET vacinado = ?, castrado = ?, atualizado_em = ? WHERE id = ?');
        $consulta->execute([$vacinado, $castrado, DataHora::agora(), $id]);
    }

    /**
     * @param int $id
     */
    public function excluir(int $id): void
    {
        $this->pdo->prepare('DELETE FROM animal WHERE id = ?')->execute([$id]);
    }

    /**
     * Animais de uma matilha.
     *
     * @param int $matilhaId
     * @return list<array<string, mixed>>
     */
    public function listarPorMatilha(int $matilhaId): array
    {
        $consulta = $this->pdo->prepare('SELECT id, apelido, porte, vacinado, castrado, recolhido FROM animal WHERE matilha_id = ? ORDER BY apelido, id');
        $consulta->execute([$matilhaId]);

        return $consulta->fetchAll();
    }

    /**
     * Define exatamente quais animais pertencem à matilha: os da lista entram
     * (saindo de outra matilha, se for o caso) e os demais saem.
     *
     * @param int       $matilhaId
     * @param list<int> $animalIds
     */
    public function definirMatilha(int $matilhaId, array $animalIds): void
    {
        $agora = DataHora::agora();
        $this->pdo->prepare('UPDATE animal SET matilha_id = NULL, atualizado_em = ? WHERE matilha_id = ?')
            ->execute([$agora, $matilhaId]);

        $insercao = $this->pdo->prepare('UPDATE animal SET matilha_id = ?, atualizado_em = ? WHERE id = ?');
        foreach ($animalIds as $animalId) {
            $insercao->execute([$matilhaId, $agora, $animalId]);
        }
    }

    /**
     * Ids da lista que existem no banco.
     *
     * @param list<int> $ids
     * @return list<int>
     */
    public function filtrarExistentes(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $marcadores = implode(',', array_fill(0, count($ids), '?'));
        $consulta = $this->pdo->prepare("SELECT id FROM animal WHERE id IN ({$marcadores})");
        $consulta->execute($ids);

        return array_map('intval', $consulta->fetchAll(PDO::FETCH_COLUMN));
    }
}
