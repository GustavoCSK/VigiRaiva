<?php

declare(strict_types=1);

/**
 * Front controller: único ponto de entrada da API (/api/*).
 */

use App\Core\Aplicacao;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;

/** @var App\Core\Container $container */
$container = require __DIR__ . '/../bootstrap.php';

$router = new Router($container);
(require __DIR__ . '/../routes/api.php')($router);

try {
    $request = Request::capturar();
} catch (HttpException $erro) {
    Response::erro($erro)->enviar();
    exit;
}

(new Aplicacao($router))->executar($request)->enviar();
