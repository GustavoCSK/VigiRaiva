<?php

declare(strict_types=1);

/**
 * Cria um usuário com perfil admin. A senha é digitada no terminal e nunca
 * fica gravada em código (spec 5.4).
 *
 * Se algum dado for recusado (e-mail inválido ou já usado, senha curta), o
 * motivo é mostrado e as perguntas são repetidas, para que o administrador
 * não fique sem ser criado sem a pessoa perceber.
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

/** Rótulos legíveis dos campos validados pelo UsuarioService. */
const ROTULOS_CAMPOS = ['nome' => 'Nome', 'email' => 'E-mail', 'senha' => 'Senha'];

/**
 * Lê uma linha do terminal.
 *
 * @param string $pergunta
 * @return string
 */
function perguntar(string $pergunta): string
{
    echo $pergunta;
    $linha = fgets(STDIN);
    if ($linha === false) {
        // Fim da entrada (ex.: dados enviados por pipeline): não há como perguntar de novo.
        fwrite(STDERR, "\nEntrada encerrada. Nenhum administrador foi criado.\n");
        exit(1);
    }

    // Alguns terminais (ex.: pipeline do PowerShell) enviam um BOM UTF-8 no início.
    return trim((string) preg_replace('/^\x{FEFF}/u', '', $linha));
}

echo "Criação do administrador do Vigiraiva\n";
echo "Use um e-mail completo (ex.: nome@dominio.com) e uma senha com 8 caracteres ou mais.\n\n";

while (true) {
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
        echo "\nAdministrador criado com id {$usuario['id']}.\n";
        echo "Entre no painel (/painel/login.html) com o e-mail {$usuario['email']} e a senha digitada.\n";
        exit(0);
    } catch (ValidacaoException $erro) {
        fwrite(STDERR, "\nATENÇÃO: o administrador NÃO foi criado.\n");
        foreach ($erro->campos as $campo => $mensagem) {
            fwrite(STDERR, '  - ' . (ROTULOS_CAMPOS[$campo] ?? $campo) . ": {$mensagem}\n");
        }
        fwrite(STDERR, "Digite os dados de novo (ou Ctrl+C para sair).\n\n");
    }
}
