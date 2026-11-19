<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\FotoService;
use App\Services\RegistroService;

/**
 * Fotos dos registros. São servidas só para usuários logados (spec 6.4).
 */
final class FotoController
{
    /**
     * @param FotoService     $fotoService
     * @param RegistroService $registroService
     */
    public function __construct(
        private readonly FotoService $fotoService,
        private readonly RegistroService $registroService
    ) {
    }

    /**
     * GET /api/fotos/{id}
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response Imagem JPEG.
     */
    public function exibir(Request $request, array $parametros): Response
    {
        return Response::arquivo($this->fotoService->arquivoParaDownload($parametros['id']), 'image/jpeg');
    }

    /**
     * POST /api/registros/{id}/fotos (multipart/form-data)
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function adicionar(Request $request, array $parametros): Response
    {
        $fotos = $this->registroService->adicionarFotos($parametros['id'], $request->arquivos('fotos'));

        return Response::json($fotos, 201);
    }

    /**
     * DELETE /api/fotos/{id}
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response
     */
    public function excluir(Request $request, array $parametros): Response
    {
        $this->fotoService->excluir($parametros['id']);

        return Response::semConteudo();
    }
}
