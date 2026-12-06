<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Core\Session;
use App\Modules\Users\Repositories\UserRepository;

/** Autenticação baseada em sessão. */
final class AuthService
{
    /** Hash descartável: gasta o mesmo tempo quando o utilizador não existe (evita enumeração por tempo). */
    private const DUMMY_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    /** @var array<string,mixed>|null|false */
    private array|null|false $cached = false;

    public function __construct(
        private Session $session,
        private UserRepository $users,
        private LoginThrottle $throttle
    ) {
    }

    public const RESULT_OK = 'ok';
    public const RESULT_INVALID = 'invalid';
    public const RESULT_BLOCKED = 'blocked';

    /** @return array{0:string,1:?array<string,mixed>} [resultado, utilizador] */
    public function attempt(string $username, string $password, string $ip): array
    {
        if ($this->throttle->isBlocked($username, $ip)) {
            return [self::RESULT_BLOCKED, null];
        }

        $user = $this->users->findByUsername($username);
        $hash = $user['password_hash'] ?? self::DUMMY_HASH;
        $valid = password_verify($password, (string) $hash) && $user !== null && (int) $user['is_active'] === 1;

        if (!$valid) {
            $this->throttle->recordFailure($username, $ip);

            return [self::RESULT_INVALID, null];
        }

        $this->throttle->clear($username);
        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        return [self::RESULT_OK, $user];
    }

    /** @param array<string,mixed> $user */
    public function login(array $user): void
    {
        $this->session->regenerate();
        $this->session->put('user_id', (int) $user['id']);
        $this->session->put('user_name', (string) $user['name']);
        $this->users->touchLogin((int) $user['id']);
        $this->cached = false;
    }

    public function logout(): void
    {
        $this->session->destroy();
        $this->cached = false;
    }

    /** @return array<string,mixed>|null utilizador autenticado e activo */
    public function user(): ?array
    {
        if ($this->cached !== false) {
            return $this->cached;
        }

        $id = $this->session->get('user_id');
        $user = is_int($id) ? $this->users->find($id) : null;

        if ($user !== null && (int) $user['is_active'] !== 1) {
            $user = null;
        }
        unset($user['password_hash']);

        return $this->cached = $user;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function isAdmin(): bool
    {
        return ($this->user()['role'] ?? null) === 'admin';
    }

    public function id(): ?int
    {
        $user = $this->user();

        return $user !== null ? (int) $user['id'] : null;
    }
}
