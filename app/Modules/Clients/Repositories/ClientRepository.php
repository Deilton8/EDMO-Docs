<?php

declare(strict_types=1);

namespace App\Modules\Clients\Repositories;

use App\Core\Database;

final class ClientRepository
{
    private const FIELDS = ['name', 'nuit', 'address', 'city', 'mobile', 'phone', 'email', 'notes'];

    public function __construct(private Database $db)
    {
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->first('SELECT * FROM clients WHERE id = ?', [$id]);
    }

    public function count(string $search): int
    {
        [$where, $params] = $this->filter($search);

        return (int) $this->db->value('SELECT COUNT(*) FROM clients' . $where, $params);
    }

    /** @return list<array<string,mixed>> */
    public function page(string $search, int $limit, int $offset): array
    {
        [$where, $params] = $this->filter($search);

        return $this->db->select(
            'SELECT * FROM clients' . $where . ' ORDER BY name LIMIT ? OFFSET ?',
            array_merge($params, [$limit, $offset])
        );
    }

    /** Pesquisa rápida para o autocompletar nos documentos. @return list<array<string,mixed>> */
    public function suggest(string $term, int $limit = 8): array
    {
        $like = '%' . Database::escapeLike($term) . '%';

        return $this->db->select(
            'SELECT id, name, nuit, address, city, mobile, phone, email FROM clients
             WHERE name LIKE ? OR nuit LIKE ? ORDER BY name LIMIT ?',
            [$like, $like, $limit]
        );
    }

    /** @param array<string,string> $data */
    public function create(array $data): int
    {
        $now = date('Y-m-d H:i:s');

        return $this->db->insert(
            'INSERT INTO clients (name, nuit, address, city, mobile, phone, email, notes, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [...$this->values($data), $now, $now]
        );
    }

    /** @param array<string,string> $data */
    public function update(int $id, array $data): void
    {
        $this->db->execute(
            'UPDATE clients SET name = ?, nuit = ?, address = ?, city = ?, mobile = ?, phone = ?, email = ?, notes = ?, updated_at = ? WHERE id = ?',
            [...$this->values($data), date('Y-m-d H:i:s'), $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->execute('DELETE FROM clients WHERE id = ?', [$id]);
    }

    public function documentCount(int $id): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM documents WHERE client_id = ?', [$id]);
    }

    /** @return array{0:string,1:list<string>} */
    private function filter(string $search): array
    {
        if ($search === '') {
            return ['', []];
        }
        $like = '%' . Database::escapeLike($search) . '%';

        return [' WHERE name LIKE ? OR nuit LIKE ? OR email LIKE ? OR mobile LIKE ?', [$like, $like, $like, $like]];
    }

    /**
     * @param array<string,string> $data
     * @return list<string>
     */
    private function values(array $data): array
    {
        return array_map(static fn (string $f): string => (string) ($data[$f] ?? ''), self::FIELDS);
    }
}
