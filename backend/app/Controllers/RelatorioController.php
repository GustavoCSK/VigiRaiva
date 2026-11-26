<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\FiltroRegistro;
use App\Services\RelatorioPdfService;
use App\Services\RelatorioService;

/**
 * Relatório manual (RN12): JSON para a tela, PDF (com gráficos) ou CSV para download.
 */
final class RelatorioController
{
    private const FORMATO_CSV = 'csv';
    private const FORMATO_PDF = 'pdf';

    /**
     * @param RelatorioService    $relatorioService
     * @param RelatorioPdfService $relatorioPdfService
     */
    public function __construct(
        private readonly RelatorioService $relatorioService,
        private readonly RelatorioPdfService $relatorioPdfService
    ) {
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

        $formato = $corpo['formato'] ?? 'json';

        if ($formato === self::FORMATO_PDF) {
            return Response::pdf(
                'relatorio-vigiraiva-' . date('Y-m-d-His') . '.pdf',
                $this->relatorioPdfService->gerar($relatorio)
            );
        }

        if ($formato === self::FORMATO_CSV) {
            return Response::csv(
                'relatorio-vigiraiva-' . date('Y-m-d-His') . '.csv',
                array_column($relatorio['colunas'], 'rotulo'),
                $relatorio['linhas']
            );
        }

        return Response::json($relatorio);
    }
}
