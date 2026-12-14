<?php

declare(strict_types=1);

/**
 * Inicialização comum à API e aos scripts de linha de comando:
 * autoload, configuração, fuso horário, exibição de erros e contêiner.
 *
 * @return App\Core\Container
 */

use App\Core\Autoloader;
use App\Core\Config;
use App\Core\Container;
use App\Core\Database;

require __DIR__ . '/app/Core/Autoloader.php';

Autoloader::registrar(__DIR__ . '/app');
Config::carregar(__DIR__ . '/config/config.php');

date_default_timezone_set(Config::obter('fuso_horario'));
mb_internal_encoding('UTF-8');

ini_set('display_errors', Config::emProducao() ? '0' : '1');
error_reporting(E_ALL);

// Avisos do PHP viram exceções: nada de falha silenciosa.
set_error_handler(static function (int $nivel, string $mensagem, string $arquivo, int $linha): bool {
    if (!(error_reporting() & $nivel)) {
        return false;
    }
    throw new ErrorException($mensagem, 0, $nivel, $arquivo, $linha);
});

$container = new Container();

$container->definir(Database::class, static fn (): Database => new Database(Config::obter('caminhos.banco')));
$container->definir(PDO::class, static fn (Container $c): PDO => $c->obter(Database::class)->pdo());

return $container;
