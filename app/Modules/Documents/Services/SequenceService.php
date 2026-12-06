<?php

declare(strict_types=1);

namespace App\Modules\Documents\Services;

use App\Core\Database;
use App\Modules\Documents\Enums\DocumentType;
use App\Modules\Settings\Services\SettingsService;

/**
 * Numeração sequencial sem falhas nem duplicados. O número só é consumido ao EMITIR,
 * dentro da mesma transacção que marca o documento como emitido: se algo falhar,
 * o número não é gasto. A linha da sequência fica bloqueada (FOR UPDATE) até ao commit.
 */
final class SequenceService
{
    public function __construct(private Database $db, private SettingsService $settings)
    {
    }

    /** Reserva e devolve o próximo número. Deve ser chamado dentro de uma transacção. */
    public function next(DocumentType $type, int $documentYear): int
    {
        $scope = $this->scope($type, $documentYear);

        $this->db->execute('INSERT IGNORE INTO sequences (doc_type, seq_year, last_number) VALUES (?, ?, 0)', [$type->value, $scope]);
        $last = (int) $this->db->value('SELECT last_number FROM sequences WHERE doc_type = ? AND seq_year = ? FOR UPDATE', [$type->value, $scope]);
        $next = max($last, $this->highestIssued($type, $documentYear)) + 1;
        $this->db->execute('UPDATE sequences SET last_number = ? WHERE doc_type = ? AND seq_year = ?', [$next, $type->value, $scope]);

        return $next;
    }

    /** Próximo número que seria atribuído (sem o consumir). */
    public function peek(DocumentType $type, int $documentYear): int
    {
        $last = (int) $this->db->value(
            'SELECT last_number FROM sequences WHERE doc_type = ? AND seq_year = ?',
            [$type->value, $this->scope($type, $documentYear)]
        );

        return max($last, $this->highestIssued($type, $documentYear)) + 1;
    }

    /**
     * Define o próximo número (útil ao migrar de outro sistema).
     * Nunca pode ser inferior ao maior número já emitido.
     */
    public function setNext(DocumentType $type, int $documentYear, int $next): bool
    {
        if ($next < 1 || $next <= $this->highestIssued($type, $documentYear)) {
            return false;
        }

        $scope = $this->scope($type, $documentYear);
        $this->db->execute('INSERT IGNORE INTO sequences (doc_type, seq_year, last_number) VALUES (?, ?, 0)', [$type->value, $scope]);
        $this->db->execute('UPDATE sequences SET last_number = ? WHERE doc_type = ? AND seq_year = ?', [$next - 1, $type->value, $scope]);

        return true;
    }

    public function label(DocumentType $type, int $number, int $year): string
    {
        if ($type === DocumentType::Invoice) {
            return $number . '/' . $year;
        }

        $prefix = $type === DocumentType::Receipt ? $this->settings->get('receipt_prefix') : $this->settings->get('delivery_prefix');
        $padding = max(1, min(10, (int) $this->settings->get('number_padding')));

        return $prefix . str_pad((string) $number, $padding, '0', STR_PAD_LEFT);
    }

    private function scope(DocumentType $type, int $year): int
    {
        return $type->resetsYearly() ? $year : 0;
    }

    private function highestIssued(DocumentType $type, int $year): int
    {
        if ($type->resetsYearly()) {
            return (int) $this->db->value(
                'SELECT COALESCE(MAX(number_seq), 0) FROM documents WHERE doc_type = ? AND number_year = ?',
                [$type->value, $year]
            );
        }

        return (int) $this->db->value('SELECT COALESCE(MAX(number_seq), 0) FROM documents WHERE doc_type = ?', [$type->value]);
    }
}
