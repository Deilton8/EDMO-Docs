<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Sessão segura: cookies HttpOnly/SameSite, modo estrito, pasta privada,
 * limites de inactividade/duração e mensagens "flash".
 */
final class Session
{
    private bool $started = false;

    public function __construct(private Config $config)
    {
    }

    public function start(bool $secure, string $cookiePath): void
    {
        if ($this->started) {
            return;
        }

        $idle = (int) $this->config->get('session.idle_timeout', 7200);

        $savePath = $this->config->storagePath('sessions');
        if (is_dir($savePath) && is_writable($savePath)) {
            session_save_path($savePath);
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        ini_set('session.gc_maxlifetime', (string) max($idle, 1440));

        session_name((string) $this->config->get('session.name', 'edmo_sid'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => $cookiePath !== '' ? $cookiePath : '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
        $this->started = true;

        $this->enforceLimits();
        $this->ageFlashData();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Lê e remove. */
    public function pull(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION[$key] ?? $default;
        unset($_SESSION[$key]);

        return $value;
    }

    /** Guarda um valor que só estará disponível no próximo pedido. */
    public function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash']['new'][$key] = $value;
    }

    /** Lê um valor "flash" definido no pedido anterior. */
    public function flashed(string $key, mixed $default = null): mixed
    {
        return $_SESSION['_flash']['old'][$key] ?? $default;
    }

    /** Previne fixação de sessão: chamar após login/logout. */
    public function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            session_destroy();
        }
        $this->started = false;
    }

    private function enforceLimits(): void
    {
        $now = time();
        $idle = (int) $this->config->get('session.idle_timeout', 7200);
        $absolute = (int) $this->config->get('session.absolute_timeout', 43200);
        $fingerprint = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');

        $born = $_SESSION['_born'] ?? null;
        $last = $_SESSION['_last'] ?? null;
        $known = $_SESSION['_fp'] ?? null;

        $expired = $born !== null
            && ($now - (int) $born > $absolute || $now - (int) $last > $idle);
        $hijacked = $known !== null && !hash_equals((string) $known, $fingerprint);

        if ($expired || $hijacked) {
            $_SESSION = [];
            session_regenerate_id(true);
            $born = null;
        }

        $_SESSION['_born'] = $born ?? $now;
        $_SESSION['_last'] = $now;
        $_SESSION['_fp'] = $fingerprint;
    }

    private function ageFlashData(): void
    {
        $_SESSION['_flash']['old'] = $_SESSION['_flash']['new'] ?? [];
        $_SESSION['_flash']['new'] = [];
    }
}
