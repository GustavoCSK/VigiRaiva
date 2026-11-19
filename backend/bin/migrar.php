<?php

declare(strict_types=1);

/**
 * Cria ou atualiza o banco SQLite executando, em ordem, as migrations de
 * backend/database/migrations que ainda não foram aplicadas.
 *
 * Uso: php backend/bin/migrar.php
 */

use App\Core\Config;
use App\Core\DataHora;
use App\Core\Database;

if (PHP_SAPI !== 'cli') {
    exit('Execute pelo terminal.');
}

/** @var App\Core\Container $container */
$container = require __DIR__ . '/../bootstrap.php';
$pdo = $container->obter(Database::class)->pdo();

$pdo->exec('CREATE TABLE IF NOT EXISTS migracao (arquivo TEXT PRIMARY KEY, executado_em TEXT NOT NULL)');
$aplicadas = $pdo->query('SELECT arquivo FROM migracao')->fetchAll(PDO::FETCH_COLUMN);

$arquivos = glob(Config::obter('caminhos.migrations') . '/*.sql') ?: [];
sort($arquivos);

$executadas = 0;
foreach ($arquivos as $arquivo) {
    $nome = basename($arquivo);
    if (in_array($nome, $aplicadas, true)) {
        continue;
    }

    $pdo->beginTransaction();
    try {
        $pdo->exec((string) file_get_contents($arquivo));
        $registro = $pdo->prepare('INSERT INTO migracao (arquivo, executado_em) VALUES (?, ?)');
        $registro->execute([$nome, DataHora::agora()]);
        $pdo->commit();
    } catch (Throwable $erro) {
        $pdo->rollBack();
        fwrite(STDERR, "Falha em {$nome}: {$erro->getMessage()}\n");
        exit(1);
    }

    echo "Aplicada: {$nome}\n";
    $executadas++;
}

foreach (['caminhos.fotos', 'caminhos.logs'] as $pasta) {
    $caminho = Config::obter($pasta);
    if (!is_dir($caminho)) {
        mkdir($caminho, 0775, true);
    }
}

echo $executadas === 0 ? "Banco já está atualizado.\n" : "Concluído: {$executadas} migration(s).\n";
