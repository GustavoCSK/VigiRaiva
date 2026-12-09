<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';
use VigiRaiva\Support\PasswordPolicy;

$cases = [
    [str_repeat('a', 12), true, '12 ASCII bytes accepted'],
    [str_repeat('a', 72), true, '72 ASCII bytes accepted'],
    [str_repeat('é', 36), true, '36 two-byte characters accepted'],
    [str_repeat('a', 11), false, 'short password rejected'],
    [str_repeat('a', 73), false, 'overlong password rejected'],
    [str_repeat('é', 37), false, 'overlong UTF-8 password rejected by bytes'],
    [str_repeat('a', 11) . "\0", false, 'NUL byte rejected'],
    [str_repeat('a', 11) . "\xff", false, 'malformed UTF-8 rejected'],
];

foreach ($cases as [$password, $expected, $label]) {
    if (PasswordPolicy::isAcceptable($password) !== $expected) {
        throw new RuntimeException('Failed: ' . $label);
    }
}
if (PasswordPolicy::isWellFormed(str_repeat('a', 11) . "\0")) {
    throw new RuntimeException('NUL byte is not a valid current-password input');
}
if (!PasswordPolicy::isWellFormed('legacy-short')) {
    throw new RuntimeException('Legacy current-password verification must not require the new length policy');
}
echo "OK password policy: UTF-8, NUL, and 12–72 byte boundaries\n";