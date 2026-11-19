<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\FiltroRegistro;
use PDO;

/**
 * Consultas agregadas do painel de estatísticas (seção 5 do PRD).
 *
 * As contagens de registros recebem o filtro com apenasContabilizados = true
 * (RN01). As métricas de triagem (validados x rejeitados, tempo até validação)
 * olham todos os status, porque medem justamente a triagem.
 */
final class EstatisticaRepository
{
    /**
     * @param PDO $pdo
     */
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Contagem agrupada por uma coluna permitida.
     *
     * @param FiltroRegistro $filtro
     * @param string         $agrupamento "tipo" | "porte" | "bairro" | "mes"
     * @return list<array{chave: ?string, total: int}>
     */
    public function contarPor(FiltroRegistro $filtro, string $agrupamento): array
    {
        $expressao = match ($agrupamento) {
            'tipo'   => 'r.tipo',
            'porte'  => 'r.porte',
            'bairro' => "COALESCE(b.nome, 'Não identificado')",
            'mes'    => "substr(r.data_hora_ocorrencia, 1, 7)",
        };
        [$where, $parametros] = FiltroRegistroSql::montar($filtro);

        $consulta = $this->pdo->prepare(
            "SELECT {$expressao} AS chave, COUNT(*) AS total
             FROM registro r LEFT JOIN bairro b ON b.id = r.bairro_id
             {$where}
             GROUP BY chave
             ORDER BY " . ($agrupamento === 'mes' ? 'chave' : 'total DESC')
        );
        $consulta->execute($parametros);

        return array_map(static fn (array $l): array => ['chave' => $l['chave'], 'total' => (int) $l['total']], $consulta->fetchAll());
    }

    /**
     * Total de registros no filtro.
     *
     * @param FiltroRegistro $filtro
     * @return int
     */
    public function contar(FiltroRegistro $filtro): int
    {
        [$where, $parametros] = FiltroRegistroSql::montar($filtro);
        $consulta = $this->pdo->prepare('SELECT COUNT(*) FROM registro r' . $where);
        $consulta->execute($parametros);

        return (int) $consulta->fetchColumn();
    }

    /**
     * Registros da população por mês (métrica do PRD), em qualquer status.
     *
     * @param FiltroRegistro $filtro Filtro sem restrição de status.
     * @return list<array{chave: string, total: int}>
     */
    public function registrosPublicosPorMes(FiltroRegistro $filtro): array
    {
        [$where, $parametros] = FiltroRegistroSql::montar($filtro);
        $where .= ($where === '' ? ' WHERE ' : ' AND ') . "r.origem = 'publico'";

        $consulta = $this->pdo->prepare(
            "SELECT substr(r.data_hora_ocorrencia, 1, 7) AS chave, COUNT(*) AS total
             FROM registro r {$where} GROUP BY chave ORDER BY chave"
        );
        $consulta->execute($parametros);

        return array_map(static fn (array $l): array => ['chave' => $l['chave'], 'total' => (int) $l['total']], $consulta->fetchAll());
    }

    /**
     * Métricas de triagem dos registros públicos no filtro.
     *
     * @param FiltroRegistro $filtro Filtro sem restrição de status.
     * @return array{total: int, validados: int, rejeitados: int, pendentes: int, media_dias_validacao: ?float}
     */
    public function triagem(FiltroRegistro $filtro): array
    {
        [$where, $parametros] = FiltroRegistroSql::montar($filtro);
        $where .= ($where === '' ? ' WHERE ' : ' AND ') . "r.origem = 'publico'";

        $consulta = $this->pdo->prepare(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN r.validado_em IS NOT NULL THEN 1 ELSE 0 END) AS validados,
                    SUM(CASE WHEN s.chave_sistema = 'rejeitado' THEN 1 ELSE 0 END) AS rejeitados,
                    SUM(CASE WHEN s.chave_sistema = 'pendente' THEN 1 ELSE 0 END) AS pendentes,
                    AVG(CASE WHEN r.validado_em IS NOT NULL
                             THEN julianday(r.validado_em) - julianday(r.criado_em) END) AS media_dias_validacao
             FROM registro r JOIN status s ON s.id = r.status_id {$where}"
        );
        $consulta->execute($parametros);
        $linha = $consulta->fetch();

        return [
            'total'                => (int) $linha['total'],
            'validados'            => (int) $linha['validados'],
            'rejeitados'           => (int) $linha['rejeitados'],
            'pendentes'            => (int) $linha['pendentes'],
            'media_dias_validacao' => $linha['media_dias_validacao'] === null ? null : round((float) $linha['media_dias_validacao'], 1),
        ];
    }

    /**
     * Quantidade de animais e situação de vacinação, castração e recolhimento.
     *
     * @return array{total: int, vacinados: int, castrados: int, recolhidos: int}
     */
    public function animais(): array
    {
        $linha = $this->pdo->query(
            "SELECT COUNT(*) AS total,
                    SUM(vacinado = 'sim') AS vacinados,
                    SUM(castrado = 'sim') AS castrados,
                    SUM(recolhido = 'sim') AS recolhidos
             FROM animal"
        )->fetch();

        return [
            'total'      => (int) $linha['total'],
            'vacinados'  => (int) $linha['vacinados'],
            'castrados'  => (int) $linha['castrados'],
            'recolhidos' => (int) $linha['recolhidos'],
        ];
    }
}
