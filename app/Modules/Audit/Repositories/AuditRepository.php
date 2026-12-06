<?php

declare(strict_types=1);

namespace App\Modules\Audit\Repositories;

use App\Core\Database;

final class AuditRepository
{
    public function __construct(private Database $db)
    {
    }

    public function add(?int $userId, string $userName, string $action, string $entity, ?int $entityId, string $details, string $ip): void
    {
        $this->db->execute(
            'INSERT INTO audit_log (user_id, user_name, action, entity, entity_id, details, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, $userName, $action, $entity, $entityId, mb_substr($details, 0, 500), $ip, date('Y-m-d H:i:s')]
        );
    }

    public function count(): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM audit_log');
    }

    /** @return list<array<string,mixed>> */
    public function page(int $limit, int $offset): array
    {
        return $this->db->select('SELECT * FROM audit_log ORDER BY id DESC LIMIT ? OFFSET ?', [$limit, $offset]);
    }
}
