<?php
declare(strict_types=1);
namespace VigiRaiva\Support;

use PDO;

final class RateLimiter
{
    public function __construct(private PDO $db, private ?\Closure $clock = null)
    {
    }

    /** @param array<int,array{string,string,int,int}> $rules */
    public function consume(array $rules): void
    {
        $now = $this->clock ? ($this->clock)() : time();
        $limited = null;
        $entries = [];
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $this->db->prepare('DELETE FROM rate_limits WHERE expira_em<=?')->execute([$now]);
            $find = $this->db->prepare('SELECT janela_inicio,contagem FROM rate_limits WHERE chave=?');
            foreach ($rules as [$scope, $identifier, $limit, $window]) {
                if ($limit < 1 || $window < 1) {
                    throw new \InvalidArgumentException('Invalid rate limit configuration');
                }
                $start = intdiv($now, $window) * $window;
                $expires = $start + $window;
                $key = hash('sha256', $scope . "\0" . $identifier);
                $find->execute([$key]);
                $current = $find->fetch(PDO::FETCH_ASSOC);
                $count = $current && (int) $current['janela_inicio'] === $start ? (int) $current['contagem'] : 0;
                if ($count >= $limit) {
                    $limited = max(1, $expires - $now);
                    break;
                }
                $entries[] = [$key, $start, $count + 1, $expires];
            }
            if ($limited === null) {
                $write = $this->db->prepare('INSERT INTO rate_limits (chave,janela_inicio,contagem,expira_em) VALUES (?,?,?,?) ON CONFLICT(chave) DO UPDATE SET janela_inicio=excluded.janela_inicio,contagem=excluded.contagem,expira_em=excluded.expira_em');
                foreach ($entries as $entry) {
                    $write->execute($entry);
                }
            }
            $this->db->exec('COMMIT');
        } catch (\Throwable $error) {
            $this->db->exec('ROLLBACK');
            throw $error;
        }
        if ($limited !== null) {
            throw new ApiError(429, 'RATE_LIMITED', 'Muitas tentativas; aguarde para tentar novamente', [], $limited);
        }
    }

    public static function setting(string $key, int $default, int $maximum): int
    {
        $value = config($key, (string) $default);
        return max(1, min($maximum, filter_var($value, FILTER_VALIDATE_INT) ?: $default));
    }
}
