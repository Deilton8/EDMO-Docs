<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Services;

use App\Core\Database;
use App\Support\Money;

/** Indicadores do painel inicial. Valores em centavos. */
final class DashboardService
{
    public function __construct(private Database $db)
    {
    }

    /** @return array{invoiced:int,received:int,outstanding:int,overdue:int,drafts:int} */
    public function indicators(): array
    {
        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');

        $invoiced = $this->sum("SELECT COALESCE(SUM(total),0) FROM documents WHERE doc_type='invoice' AND status='issued' AND issue_date BETWEEN ? AND ?", [$monthStart, $monthEnd]);
        $received = $this->sum("SELECT COALESCE(SUM(total),0) FROM documents WHERE doc_type='receipt' AND status='issued' AND issue_date BETWEEN ? AND ?", [$monthStart, $monthEnd]);

        $open = $this->db->select(
            "SELECT i.id, i.total, i.due_date,
                    (SELECT COALESCE(SUM(r.total),0) FROM documents r WHERE r.related_id = i.id AND r.doc_type='receipt' AND r.status='issued') AS paid
             FROM documents i WHERE i.doc_type='invoice' AND i.status='issued'"
        );

        $outstanding = 0;
        $overdue = 0;
        $today = date('Y-m-d');
        foreach ($open as $invoice) {
            $balance = max(0, Money::fromDb($invoice['total']) - Money::fromDb($invoice['paid']));
            $outstanding += $balance;
            if ($balance > 0 && $invoice['due_date'] !== null && $invoice['due_date'] < $today) {
                $overdue++;
            }
        }

        return [
            'invoiced'    => $invoiced,
            'received'    => $received,
            'outstanding' => $outstanding,
            'overdue'     => $overdue,
            'drafts'      => (int) $this->db->value("SELECT COUNT(*) FROM documents WHERE status = 'draft'"),
        ];
    }

    /** @return list<array<string,mixed>> */
    public function recent(int $limit = 8): array
    {
        return $this->db->select(
            'SELECT id, doc_type, status, number_label, party_name, total, issue_date, updated_at
             FROM documents ORDER BY updated_at DESC, id DESC LIMIT ?',
            [$limit]
        );
    }

    /** @param list<mixed> $params */
    private function sum(string $sql, array $params): int
    {
        return Money::fromDb($this->db->value($sql, $params));
    }
}
