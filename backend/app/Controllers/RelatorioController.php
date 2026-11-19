<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\FiltroRegistro;
use App\Services\RelatorioService;

/**
 * Relatório manual (RN12): JSON para a tela/impressão ou CSV para download.
 */
final class RelatorioController
{
    private const FORMATO_CSV = 'csv';

    /**
     * @param RelatorioService $relatorioService
     */
    public function __construct(private readonly RelatorioService $relatorioService)
    {
    }

    /**
     * GET /api/relatorios/campos
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function campos(Request $request, array $parametros): Response
    {
        return Response::json($this->relatorioService->campos());
    }

    /**
     * POST /api/relatorios  { filtros, campos, formato }
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function gerar(Request $request, array $parametros): Response
    {
        $corpo = $request->corpo();
        $filtro = FiltroRegistro::deDados(is_array($corpo['filtros'] ?? null) ? $corpo['filtros'] : []);
        $campos = is_array($corpo['campos'] ?? null) ? $corpo['campos'] : [];

        $relatorio = $this->relatorioService->gerar($filtro, $campos, $request->usuarioLogado());

        if (($corpo['formato'] ?? 'json') === self::FORMATO_CSV) {
            return Response::csv(
                'relatorio-vigiraiva-' . date('Y-m-d-His') . '.csv',
                array_column($relatorio['colunas'], 'rotulo'),
                $relatorio['linhas']
            );
        }

        return Response::json($relatorio);
    }
}
