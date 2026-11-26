<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Enums\Condicao;
use App\Enums\OrigemRegistro;
use App\Enums\Perfil;
use App\Enums\Porte;
use App\Enums\SituacaoProcedimento;
use App\Enums\TipoLesao;
use App\Enums\TipoRegistro;
use App\Services\TurnstileService;

/**
 * GET /api/opcoes: valores e rótulos dos enums. Assim o frontend não
 * duplica as opções dos formulários (fonte única: App\Enums).
 */
final class OpcoesController
{
    /**
     * @param TurnstileService $turnstileService
     */
    public function __construct(private readonly TurnstileService $turnstileService)
    {
    }

    /**
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function listar(Request $request, array $parametros): Response
    {
        return Response::json([
            'tipo'      => TipoRegistro::opcoes(),
            'origem'    => OrigemRegistro::opcoes(),
            'porte'     => Porte::opcoes(),
            'condicao'  => Condicao::opcoes(),
            'lesao'     => TipoLesao::opcoes(),
            'situacao'  => SituacaoProcedimento::opcoes(),
            'perfil'    => Perfil::opcoes(),
            // Para o mapa do formulário recusar na hora um GPS fora do município (RN09).
            'limites_municipio' => Config::obter('limites_municipio'),
            // Chave pública do Cloudflare Turnstile (null = verificação desligada).
            'turnstile_site_key' => $this->turnstileService->chaveDoSite(),
        ]);
    }
}
