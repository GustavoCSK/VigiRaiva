<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\RegistroService;

/**
 * Formulário público e anônimo (Persona A e UBS, RN13).
 *
 * RN04: esta rota não abre sessão, não lê IP e não define cookies.
 */
final class PublicoRegistroController
{
    /**
     * @param RegistroService $registroService
     */
    public function __construct(private readonly RegistroService $registroService)
    {
    }

    /**
     * POST /api/publico/registros (multipart/form-data).
     *
     * @param Request           $request
     * @param array<string,int> $parametros
     * @return Response 201 com o protocolo.
     */
    public function criar(Request $request, array $parametros): Response
    {
        $resultado = $this->registroService->criarPublico($request->corpo(), $request->arquivos('fotos'));

        return Response::json($resultado, 201);
    }
}
