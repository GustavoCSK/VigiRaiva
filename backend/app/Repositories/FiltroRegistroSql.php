<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\FiltroRegistro;

/**
 * Traduz um FiltroRegistro (RN11) em cláusula WHERE com parâmetros.
 *
 * Compartilhado pelos repositórios de registros, estatísticas e relatórios,
 * para que os filtros funcionem igual em todas as telas.
 */
final class FiltroRegistroSql
{
    /**
     * @param FiltroRegistro $filtro
     * @param string         $alias Alias da tabela registro na consulta.
     * @return array{0: string, 1: list<mixed>} [" WHERE ...", parâmetros]
     */
    public static function montar(FiltroRegistro $filtro, string $alias = 'r'): array
    {
        $condicoes = [];
        $parametros = [];

        if ($filtro->dataInicio !== null) {
            $condicoes[] = "{$alias}.data_hora_ocorrencia >= ?";
            $parametros[] = $filtro->dataInicio . ' 00:00:00';
        }
        if ($filtro->dataFim !== null) {
            $condicoes[] = "{$alias}.data_hora_ocorrencia <= ?";
            $parametros[] = $filtro->dataFim . ' 23:59:59';
        }
        if ($filtro->bairroId === FiltroRegistro::SEM_BAIRRO) {
            $condicoes[] = "{$alias}.bairro_id IS NULL";
        } elseif ($filtro->bairroId !== null) {
            $condicoes[] = "{$alias}.bairro_id = ?";
            $parametros[] = $filtro->bairroId;
        }
        if ($filtro->tipo !== null) {
            $condicoes[] = "{$alias}.tipo = ?";
            $parametros[] = $filtro->tipo->value;
        }
        if ($filtro->statusIds !== []) {
            $marcadores = implode(',', array_fill(0, count($filtro->statusIds), '?'));
            $condicoes[] = "{$alias}.status_id IN ({$marcadores})";
            array_push($parametros, ...$filtro->statusIds);
        }
        if ($filtro->porte !== null) {
            $condicoes[] = "{$alias}.porte = ?";
            $parametros[] = $filtro->porte->value;
        }
        if ($filtro->apenasContabilizados) {
            $condicoes[] = "{$alias}.status_id IN (SELECT id FROM status WHERE contabiliza_estatistica = 1)";
        }

        $where = $condicoes === [] ? '' : ' WHERE ' . implode(' AND ', $condicoes);

        return [$where, $parametros];
    }
}
