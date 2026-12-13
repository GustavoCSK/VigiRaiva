<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (!is_string($path) || str_contains($path, "\0") || str_contains(rawurldecode($path), '..') || str_contains($path, '\\')) {
    http_response_code(404);
    return true;
}
if (str_starts_with($path, '/api/')) {
    require dirname(__DIR__) . '/backend/public/index.php';
    return true;
}
if ($path === '/') {
    $path = '/index.html';
}
if (!preg_match('~^/(?:index\.html|structured-data\.js|manifest\.json|robots\.txt|sitemap\.xml|pages/[a-zA-Z0-9/_-]+\.html|assets/[a-zA-Z0-9/_-]+\.(?:css|js|mjs|png|jpg|jpeg|svg|webp|ico|ttf))$~', $path)) {
    http_response_code(404);
    return true;
}
$root = realpath(dirname(__DIR__) . '/frontend');
$file = realpath($root . $path);
if (!$file || !str_starts_with($file, $root . DIRECTORY_SEPARATOR) || !is_file($file)) {
    http_response_code(404);
    return true;
}
if (str_ends_with($file, '.mjs')) {
    header('Content-Type: text/javascript; charset=utf-8');
    readfile($file);
    return true;
}
return false;
