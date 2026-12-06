<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Core\Config;
use App\Core\Database;

/** Limita tentativas de login falhadas por nome de utilizador e por IP numa janela de tempo. */
final class LoginThrottle
{
    public function __construct(private Database $db, private Config $config)
    {
    }

    public function isBlocked(string $username, string $ip): bool
    {
        $since = $this->windowStart();
        $byUser = (int) $this->db->value(
            'SELECT COUNT(*) FROM login_attempts WHERE identifier = ? AND attempted_at >= ?',
            [mb_strtolower($username), $since]
        );
        $byIp = (int) $this->db->value(
            'SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at >= ?',
            [$ip, $since]
        );

        return $byUser >= (int) $this->config->get('security.login_max_attempts', 5)
            || $byIp >= (int) $this->config->get('security.login_max_ip_attempts', 25);
    }

    public function recordFailure(string $username, string $ip): void
    {
        $this->db->execute(
            'INSERT INTO login_attempts (identifier, ip, attempted_at) VALUES (?, ?, ?)',
            [mb_strtolower($username), $ip, date('Y-m-d H:i:s')]
        );
        // Limpeza oportunista de registos antigos.
        $this->db->execute('DELETE FROM login_attempts WHERE attempted_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    }

    public function clear(string $username): void
    {
        $this->db->execute('DELETE FROM login_attempts WHERE identifier = ?', [mb_strtolower($username)]);
    }

    public function windowMinutes(): int
    {
        return (int) $this->config->get('security.login_window_minutes', 15);
    }

    private function windowStart(): string
    {
        return date('Y-m-d H:i:s', time() - $this->windowMinutes() * 60);
    }
}
