<?php

declare(strict_types=1);

namespace App\Modules\Users\Repositories;

use App\Core\Database;

final class UserRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->first('SELECT * FROM users WHERE id = ?', [$id]);
    }

    /** @return array<string,mixed>|null */
    public function findByUsername(string $username): ?array
    {
        return $this->db->first('SELECT * FROM users WHERE username = ?', [mb_strtolower($username)]);
    }

    /** @return list<array<string,mixed>> */
    public function all(): array
    {
        return $this->db->select('SELECT id, name, username, email, role, is_active, last_login_at FROM users ORDER BY name');
    }

    public function usernameTaken(string $username, ?int $exceptId = null): bool
    {
        return (int) $this->db->value(
            'SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?',
            [mb_strtolower($username), $exceptId ?? 0]
        ) > 0;
    }

    public function emailTaken(string $email, ?int $exceptId = null): bool
    {
        return (int) $this->db->value(
            'SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?',
            [mb_strtolower($email), $exceptId ?? 0]
        ) > 0;
    }

    public function countActiveAdmins(?int $exceptId = null): int
    {
        return (int) $this->db->value(
            "SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1 AND id <> ?",
            [$exceptId ?? 0]
        );
    }

    public function count(): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM users');
    }

    public function create(string $name, string $username, ?string $email, string $passwordHash, string $role, bool $active): int
    {
        $now = date('Y-m-d H:i:s');

        return $this->db->insert(
            'INSERT INTO users (name, username, email, password_hash, role, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$name, mb_strtolower($username), $this->emailOrNull($email), $passwordHash, $role, (int) $active, $now, $now]
        );
    }

    public function update(int $id, string $name, string $username, ?string $email, string $role, bool $active): void
    {
        $this->db->execute(
            'UPDATE users SET name = ?, username = ?, email = ?, role = ?, is_active = ?, updated_at = ? WHERE id = ?',
            [$name, mb_strtolower($username), $this->emailOrNull($email), $role, (int) $active, date('Y-m-d H:i:s'), $id]
        );
    }

    public function updatePassword(int $id, string $hash): void
    {
        $this->db->execute('UPDATE users SET password_hash = ?, updated_at = ? WHERE id = ?', [$hash, date('Y-m-d H:i:s'), $id]);
    }

    public function touchLogin(int $id): void
    {
        $this->db->execute('UPDATE users SET last_login_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
    }

    /** O e-mail é opcional: vazio guarda-se como NULL (permite vários utilizadores sem e-mail). */
    private function emailOrNull(?string $email): ?string
    {
        $email = trim((string) $email);

        return $email === '' ? null : mb_strtolower($email);
    }
}
