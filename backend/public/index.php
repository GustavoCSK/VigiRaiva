<?php

declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Controllers\ApiController;
use VigiRaiva\Support\ApiError;

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$isPublic = ($method === 'GET' && $path === '/api/territorio')
    || ($method === 'POST' && $path === '/api/ocorrencias')
    || ($method === 'GET' && ($path === '/api/health' || $path === '/health'))
    || ($method === 'GET' && $path === '/api/ready')
    || ($method === 'GET' && $path === '/api/version')
    || ($method === 'GET' && $path === '/api/indicadores');
if (!$isPublic) {
    ini_set('session.use_strict_mode', '1');
    session_name('VIGIRAIVA_SESS');
    session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Lax', 'path' => '/']);
    session_start();
}
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
try {
    (new ApiController(database(), dirname(__DIR__)))->handle($method, $path);
} catch (ApiError $error) {
    http_response_code($error->status);
    if ($error->retryAfter !== null) {
        header('Retry-After: ' . $error->retryAfter);
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => ['code' => $error->errorCode, 'message' => $error->getMessage(), 'fields' => (object) $error->fields]], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => ['code' => 'UNAVAILABLE', 'message' => 'Serviço temporariamente indisponível']], JSON_UNESCAPED_UNICODE);
}
