<?php

declare(strict_types=1);

/**
 * Roteador do servidor embutido do PHP (APENAS desenvolvimento).
 *
 * Uso: php -S localhost:8000 router.php  (ou o script iniciar.ps1)
 *
 * - /api/*  → backend/public/index.php
 * - demais  → arquivos estáticos de frontend/
 * - backend/ nunca é servido diretamente.
 */

$caminho = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

if ($caminho === '/api' || str_starts_with($caminho, '/api/')) {
    require __DIR__ . '/backend/public/index.php';
    return true;
}

$raizFrontend = realpath(__DIR__ . '/frontend');
$alvo = $caminho === '/' ? '/index.html' : $caminho;
if (str_ends_with($alvo, '/')) {
    $alvo .= 'index.html';
}
$arquivo = realpath($raizFrontend . $alvo);

// Bloqueia "../" e qualquer caminho fora de frontend/.
if ($arquivo === false || !str_starts_with($arquivo, $raizFrontend) || !is_file($arquivo)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Página não encontrada.';
    return true;
}

$tipos = [
    'html' => 'text/html; charset=utf-8',
    'css'  => 'text/css; charset=utf-8',
    'js'   => 'text/javascript; charset=utf-8',
    'json' => 'application/json; charset=utf-8',
    'png'  => 'image/png',
    'jpg'  => 'image/jpeg',
    'svg'  => 'image/svg+xml',
    'ico'  => 'image/x-icon',
    'webmanifest' => 'application/manifest+json',
];
$extensao = strtolower(pathinfo($arquivo, PATHINFO_EXTENSION));

// Mesmos cabeçalhos que o INSTALACAO.md manda configurar no Apache/Nginx (seção 7).
header_remove('X-Powered-By');
header('Content-Type: ' . ($tipos[$extensao] ?? 'application/octet-stream'));
// Desenvolvimento: o navegador sempre confere se há versão nova (evita JS/CSS antigos em cache).
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header(
    "Content-Security-Policy: default-src 'self'; img-src 'self' data: blob: https://tile.openstreetmap.org; "
    . "style-src 'self'; script-src 'self' https://challenges.cloudflare.com; "
    . "frame-src https://challenges.cloudflare.com; connect-src 'self'; object-src 'none'; frame-ancestors 'none'; "
    . "base-uri 'none'; form-action 'self'"
);
// Só o GPS é usado (formulário de registro); o resto fica desligado.
header('Permissions-Policy: geolocation=(self), camera=(), microphone=(), payment=(), usb=()');
header('Cross-Origin-Opener-Policy: same-origin');
readfile($arquivo);
return true;
