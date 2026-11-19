<?php

declare(strict_types=1);

/**
 * Cria um usuário com perfil admin. A senha é digitada no terminal e nunca
 * fica gravada em código (spec 5.4).
 *
 * Uso: php backend/bin/criar-admin.php
 */

use App\Core\Exceptions\ValidacaoException;
use App\Enums\Perfil;
use App\Services\UsuarioService;

if (PHP_SAPI !== 'cli') {
    exit('Execute pelo terminal.');
}

/** @var App\Core\Container $container */
$container = require __DIR__ . '/../bootstrap.php';

/**
 * Lê uma linha do terminal.
 *
 * @param string $pergunta
 * @return string
 */
function perguntar(string $pergunta): string
{
    echo $pergunta;
    $linha = (string) fgets(STDIN);

    // Alguns terminais (ex.: pipeline do PowerShell) enviam um BOM UTF-8 no início.
    return trim((string) preg_replace('/^\x{FEFF}/u', '', $linha));
}

$nome = perguntar('Nome: ');
$email = perguntar('E-mail: ');
$senha = perguntar('Senha (mínimo 8 caracteres): ');

try {
    $usuario = $container->obter(UsuarioService::class)->criar([
        'nome'   => $nome,
        'email'  => $email,
        'senha'  => $senha,
        'perfil' => Perfil::Admin->value,
    ]);
    echo "Administrador criado com id {$usuario['id']}.\n";
} catch (ValidacaoException $erro) {
    foreach ($erro->campos as $campo => $mensagem) {
        fwrite(STDERR, "{$campo}: {$mensagem}\n");
    }
    exit(1);
}
