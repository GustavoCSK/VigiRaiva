<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';
VigiRaiva\Support\Migrator::run(database(), dirname(__DIR__) . '/database/migrations');
echo "Migrations applied\n";
