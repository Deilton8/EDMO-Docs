<?php

declare(strict_types=1);

namespace App\Modules\Documents\Repositories;

use App\Core\Database;
use App\Modules\Documents\Enums\DocumentType;
use App\Modules\Documents\Services\DocumentColumns;
use App\Modules\Documents\Services\DocumentData;
use App\Support\Money;

/** Acesso à tabela `documents` e respectivos itens. Devolve valores já tipados (centavos, milésimos). */
final class DocumentRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @return array<string,mixed>|null */
    public function find(int $id, ?DocumentType $type = null, bool $lock = false): ?array
    {
        $sql = 'SELECT * FROM documents WHERE id = ?';
        $params = [$id];
        if ($type !== null) {
            $sql .= ' AND doc_type = ?';
            $params[] = $type->value;
        }
        $row = $this->db->first($sql . ($lock ? ' FOR UPDATE' : ''), $params);

        return $row === null ? null : $this->hydrate($row);
    }

    /** @return list<array<string,mixed>> */
    public function items(int $documentId): array
    {
        $rows = $this->db->select('SELECT * FROM document_items WHERE document_id = ? ORDER BY position', [$documentId]);

        return array_map(static fn (array $r): array => [
            'description' => (string) $r['description'],
            'quantity'    => Money::quantityFromDb($r['quantity']),
            'unit'        => (string) $r['unit'],
            'unit_price'  => Money::fromDb($r['unit_price']),
            'line_total'  => Money::fromDb($r['line_total']),
        ], $rows);
    }

    /** @param array{q?:string,status?:string} $filters */
    public function count(DocumentType $type, array $filters): int
    {
        [$where, $params] = $this->filter($type, $filters);

        return (int) $this->db->value('SELECT COUNT(*) FROM documents d' . $where, $params);
    }

    /**
     * @param array{q?:string,status?:string} $filters
     * @return list<array<string,mixed>>
     */
    public function page(DocumentType $type, array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->filter($type, $filters);

        // Para facturas, soma os recibos emitidos associados (estado de pagamento).
        $paid = $type === DocumentType::Invoice
            ? "(SELECT COALESCE(SUM(r.total), 0) FROM documents r WHERE r.related_id = d.id AND r.doc_type = 'receipt' AND r.status = 'issued')"
            : '0';

        $rows = $this->db->select(
            "SELECT d.*, {$paid} AS paid_total FROM documents d{$where} ORDER BY d.issue_date DESC, d.id DESC LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );

        return array_map(fn (array $r): array => $this->hydrate($r), $rows);
    }

    /** Total já recebido (recibos emitidos) de uma factura, em centavos. */
    public function paidTotal(int $invoiceId): int
    {
        return Money::fromDb($this->db->value(
            "SELECT COALESCE(SUM(total), 0) FROM documents WHERE related_id = ? AND doc_type = 'receipt' AND status = 'issued'",
            [$invoiceId]
        ));
    }

    /** Documentos de um tipo ligados a uma factura. @return list<array<string,mixed>> */
    public function linked(int $relatedId, DocumentType $type): array
    {
        $rows = $this->db->select(
            'SELECT * FROM documents WHERE related_id = ? AND doc_type = ? ORDER BY id DESC',
            [$relatedId, $type->value]
        );

        return array_map(fn (array $r): array => $this->hydrate($r), $rows);
    }

    /** Facturas emitidas (para associar a recibos/notas). @return list<array<string,mixed>> */
    public function issuedInvoices(int $limit = 300): array
    {
        $rows = $this->db->select(
            "SELECT id, number_label, party_name, total, issue_date FROM documents
             WHERE doc_type = 'invoice' AND status = 'issued' ORDER BY issue_date DESC, id DESC LIMIT ?",
            [$limit]
        );

        return array_map(fn (array $r): array => $this->hydrate($r), $rows);
    }

    public function insert(DocumentType $type, DocumentData $data, ?int $userId): int
    {
        return $this->db->transaction(function () use ($type, $data, $userId): int {
            $now = date('Y-m-d H:i:s');
            $columns = DocumentColumns::WRITABLE;
            $values = $this->dbValues($data->fields);

            $sql = 'INSERT INTO documents (doc_type, created_by, created_at, updated_at, ' . implode(', ', $columns) . ') VALUES (?, ?, ?, ?, '
                . implode(', ', array_fill(0, count($columns), '?')) . ')';
            $id = $this->db->insert($sql, [$type->value, $userId, $now, $now, ...array_map(static fn (string $c) => $values[$c], $columns)]);

            $this->writeItems($id, $data->items);

            return $id;
        });
    }

    public function update(int $id, DocumentData $data): void
    {
        $this->db->transaction(function () use ($id, $data): void {
            $columns = DocumentColumns::WRITABLE;
            $values = $this->dbValues($data->fields);

            $set = implode(', ', array_map(static fn (string $c): string => "{$c} = ?", $columns));
            $this->db->execute(
                "UPDATE documents SET {$set}, updated_at = ? WHERE id = ? AND status = 'draft'",
                [...array_map(static fn (string $c) => $values[$c], $columns), date('Y-m-d H:i:s'), $id]
            );

            $this->db->execute('DELETE FROM document_items WHERE document_id = ?', [$id]);
            $this->writeItems($id, $data->items);
        });
    }

    public function markIssued(int $id, int $number, int $year, string $label, int $userId): void
    {
        $now = date('Y-m-d H:i:s');
        $this->db->execute(
            "UPDATE documents SET status = 'issued', number_seq = ?, number_year = ?, number_label = ?, issued_at = ?, issued_by = ?, updated_at = ?
             WHERE id = ? AND status = 'draft'",
            [$number, $year, $label, $now, $userId, $now, $id]
        );
    }

    public function markCancelled(int $id, string $reason, int $userId): void
    {
        $now = date('Y-m-d H:i:s');
        $this->db->execute(
            "UPDATE documents SET status = 'cancelled', cancel_reason = ?, cancelled_at = ?, cancelled_by = ?, updated_at = ?
             WHERE id = ? AND status = 'issued'",
            [$reason, $now, $userId, $now, $id]
        );
    }

    /** Só rascunhos podem ser eliminados. */
    public function deleteDraft(int $id): bool
    {
        return $this->db->execute("DELETE FROM documents WHERE id = ? AND status = 'draft'", [$id]) > 0;
    }

    // ---------------------------------------------------------------

    /**
     * @param array{q?:string,status?:string} $filters
     * @return array{0:string,1:list<mixed>}
     */
    private function filter(DocumentType $type, array $filters): array
    {
        $where = ' WHERE d.doc_type = ?';
        $params = [$type->value];

        $status = $filters['status'] ?? '';
        if (in_array($status, ['draft', 'issued', 'cancelled'], true)) {
            $where .= ' AND d.status = ?';
            $params[] = $status;
        }

        $term = trim($filters['q'] ?? '');
        if ($term !== '') {
            $like = '%' . Database::escapeLike($term) . '%';
            $where .= ' AND (d.party_name LIKE ? OR d.number_label LIKE ? OR d.party_nuit LIKE ?)';
            array_push($params, $like, $like, $like);
        }

        return [$where, $params];
    }

    /**
     * @param array<string,mixed> $fields
     * @return array<string,mixed>
     */
    private function dbValues(array $fields): array
    {
        $values = [];
        foreach (DocumentColumns::WRITABLE as $column) {
            $value = $fields[$column] ?? null;

            if (in_array($column, DocumentColumns::MONEY, true)) {
                $value = Money::toDb((int) $value);
            } elseif ($column === 'data') {
                $value = json_encode($value ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            } elseif (in_array($column, ['party_name', 'party_nuit', 'party_address', 'party_city', 'party_mobile', 'party_phone', 'party_email', 'currency'], true)) {
                $value = (string) ($value ?? '');
            } elseif ($column === 'vat_rate_bp') {
                $value = (int) $value;
            }
            $values[$column] = $value === '' && in_array($column, ['due_date', 'notes'], true) ? null : $value;
        }

        return $values;
    }

    /** @param list<array{description:string,quantity:int,unit:string,unit_price:int,line_total:int}> $items */
    private function writeItems(int $documentId, array $items): void
    {
        foreach ($items as $position => $item) {
            $this->db->execute(
                'INSERT INTO document_items (document_id, position, description, quantity, unit, unit_price, line_total) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $documentId, $position + 1, $item['description'], Money::quantityToDb($item['quantity']),
                    $item['unit'], Money::toDb($item['unit_price']), Money::toDb($item['line_total']),
                ]
            );
        }
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function hydrate(array $row): array
    {
        foreach (DocumentColumns::MONEY as $column) {
            if (array_key_exists($column, $row)) {
                $row[$column] = Money::fromDb($row[$column]);
            }
        }
        if (array_key_exists('paid_total', $row)) {
            $row['paid_total'] = Money::fromDb($row['paid_total']);
        }
        if (array_key_exists('data', $row)) {
            $decoded = is_string($row['data']) && $row['data'] !== '' ? json_decode($row['data'], true) : [];
            $row['data'] = is_array($decoded) ? $decoded : [];
        }
        foreach (['id', 'client_id', 'related_id', 'vat_rate_bp', 'number_seq', 'number_year'] as $column) {
            if (isset($row[$column])) {
                $row[$column] = (int) $row[$column];
            }
        }

        return $row;
    }
}
