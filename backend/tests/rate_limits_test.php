<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

$path = sys_get_temp_dir() . '/vigi-rate-' . bin2hex(random_bytes(6)) . '.sqlite';
$first = new PDO('sqlite:' . $path);
$second = new PDO('sqlite:' . $path);
foreach ([$first, $second] as $db) {
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('PRAGMA busy_timeout=5000');
}
VigiRaiva\Support\Migrator::run($first, dirname(__DIR__) . '/database/migrations');
$clock = static fn(): int => 1000;
$a = new VigiRaiva\Support\RateLimiter($first, $clock);
$b = new VigiRaiva\Support\RateLimiter($second, $clock);
$a->consume([['login_ip', '127.0.0.1', 2, 60], ['login_user', 'synthetic', 3, 60]]);
$b->consume([['login_ip', '127.0.0.1', 2, 60], ['login_user', 'synthetic', 3, 60]]);
try {
    $a->consume([['login_ip', '127.0.0.1', 2, 60], ['login_user', 'synthetic', 3, 60]]);
    throw new RuntimeException('Limit not enforced across connections');
} catch (VigiRaiva\Support\ApiError $error) {
    if ($error->status !== 429 || $error->retryAfter !== 20) {
        throw new RuntimeException('Incorrect 429 or Retry-After');
    }
}
$count = $first->query('SELECT SUM(contagem) FROM rate_limits')->fetchColumn();
if ((int) $count !== 4) {
    throw new RuntimeException('Rejected batch consumed partial quota');
}
$later = new VigiRaiva\Support\RateLimiter($second, static fn(): int => 1060);
$later->consume([['login_ip', '127.0.0.1', 2, 60], ['login_user', 'synthetic', 3, 60]]);
echo "OK persistent rate limits\n";
