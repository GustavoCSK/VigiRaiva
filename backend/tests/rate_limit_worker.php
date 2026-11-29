<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

try {
    (new VigiRaiva\Support\RateLimiter(database(), static fn(): int => 1000))->consume([['synthetic_concurrent', 'same-client', 1, 60]]);
    echo "allowed\n";
} catch (VigiRaiva\Support\ApiError $error) {
    if ($error->status !== 429) {
        throw $error;
    }
    echo "blocked\n";
}
