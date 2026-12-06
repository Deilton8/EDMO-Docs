<?php

declare(strict_types=1);

namespace App\Modules\Documents\Services;

use App\Core\Database;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\ValidationException;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Clients\Repositories\ClientRepository;
use App\Modules\Documents\Contracts\DocumentTypeHandler;
use App\Modules\Documents\Enums\DocumentStatus;
use App\Modules\Documents\Repositories\DocumentRepository;
use App\Support\Format;

/**
 * Ciclo de vida comum a todos os documentos:
 *
 *   rascunho ──emitir──▶ emitido ──anular──▶ anulado
 *      │ (editável, eliminável)   (imutável: só se anula, com motivo)
 *
 * O número oficial só é atribuído ao emitir, de forma atómica.
 */
final class DocumentService
{
    public function __construct(
        private DocumentRepository $documents,
        private SequenceService $sequences,
        private ClientRepository $clients,
        private AuditLogger $audit,
        private Database $db
    ) {
    }

    /**
     * @param array<string,mixed> $input
     * @param array<string,mixed> $actor
     */
    public function create(DocumentTypeHandler $handler, array $input, array $actor, bool $issue): int
    {
        $data = $handler->build($input, $actor);
        if ($issue) {
            $handler->assertIssuable($data);
        }
        $this->resolveClient($data, $input);

        return $this->db->transaction(function () use ($handler, $data, $actor, $issue): int {
            $id = $this->documents->insert($handler->type(), $data, (int) $actor['id']);
            $this->audit->log('doc_create', $handler->type()->value, $id);
            if ($issue) {
                $this->issueLocked($handler, $id, $actor);
            }

            return $id;
        });
    }

    /**
     * @param array<string,mixed> $input
     * @param array<string,mixed> $actor
     */
    public function update(DocumentTypeHandler $handler, int $id, array $input, array $actor, bool $issue): void
    {
        $document = $this->documents->find($id, $handler->type()) ?? throw new HttpException(404);
        $this->assertStatus($document, DocumentStatus::Draft, 'Só é possível editar rascunhos.');

        $data = $handler->build($input, $actor);
        if ($issue) {
            $handler->assertIssuable($data);
        }
        $this->resolveClient($data, $input);

        $this->db->transaction(function () use ($handler, $id, $data, $actor, $issue): void {
            $this->documents->update($id, $data);
            $this->audit->log('doc_update', $handler->type()->value, $id);
            if ($issue) {
                $this->issueLocked($handler, $id, $actor);
            }
        });
    }

    /** Emite um rascunho já guardado. @param array<string,mixed> $actor */
    public function issue(DocumentTypeHandler $handler, int $id, array $actor): void
    {
        $this->db->transaction(fn () => $this->issueLocked($handler, $id, $actor));
    }

    /** @param array<string,mixed> $actor */
    public function cancel(int $id, string $reason, array $actor): void
    {
        $reason = Format::squish($reason);
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
            throw ValidationException::field('reason', 'Indique o motivo da anulação (entre 5 e 255 caracteres).');
        }

        $this->db->transaction(function () use ($id, $reason, $actor): void {
            $document = $this->documents->find($id, null, true) ?? throw new HttpException(404);
            $this->assertStatus($document, DocumentStatus::Issued, 'Só é possível anular documentos emitidos.');

            $this->documents->markCancelled($id, $reason, (int) $actor['id']);
            $this->audit->log('doc_cancel', (string) $document['doc_type'], $id, $document['number_label'] . ': ' . $reason);
        });
    }

    /** @param array<string,mixed> $actor */
    public function delete(int $id, array $actor): void
    {
        $document = $this->documents->find($id) ?? throw new HttpException(404);
        $this->assertStatus($document, DocumentStatus::Draft, 'Só é possível eliminar rascunhos.');

        if ($this->documents->deleteDraft($id)) {
            $this->audit->log('doc_delete', (string) $document['doc_type'], $id);
        }
    }

    /**
     * Cria um novo rascunho a partir de um documento existente (data de hoje, sem número).
     *
     * @param array<string,mixed> $actor
     */
    public function duplicate(DocumentTypeHandler $handler, int $id, array $actor): int
    {
        $document = $this->documents->find($id, $handler->type()) ?? throw new HttpException(404);
        $data = DocumentData::fromStored($document, $this->documents->items($id));

        $today = Format::today();
        if (!empty($data->fields['due_date']) && !empty($document['issue_date'])) {
            $days = (int) (new \DateTimeImmutable((string) $document['issue_date']))->diff(new \DateTimeImmutable((string) $data->fields['due_date']))->format('%r%a');
            $data->fields['due_date'] = Format::addDays($today, max(0, $days));
        }
        $data->fields['issue_date'] = $today;

        $newId = $this->documents->insert($handler->type(), $data, (int) $actor['id']);
        $this->audit->log('doc_duplicate', $handler->type()->value, $newId, 'a partir de #' . $id);

        return $newId;
    }

    // ---------------------------------------------------------------

    /**
     * Emite dentro de uma transacção já aberta: bloqueia a linha, valida e atribui o número.
     *
     * @param array<string,mixed> $actor
     */
    private function issueLocked(DocumentTypeHandler $handler, int $id, array $actor): void
    {
        $document = $this->documents->find($id, $handler->type(), true) ?? throw new HttpException(404);
        $this->assertStatus($document, DocumentStatus::Draft, 'Este documento já foi emitido.');

        $handler->assertIssuable(DocumentData::fromStored($document, $this->documents->items($id)));

        $year = (int) substr((string) $document['issue_date'], 0, 4);
        $number = $this->sequences->next($handler->type(), $year);
        $label = $this->sequences->label($handler->type(), $number, $year);

        $this->documents->markIssued($id, $number, $year, $label, (int) $actor['id']);
        $this->audit->log('doc_issue', $handler->type()->value, $id, $label);
    }

    /** @param array<string,mixed> $document */
    private function assertStatus(array $document, DocumentStatus $expected, string $message): void
    {
        if ($document['status'] !== $expected->value) {
            throw new ValidationException(['status' => [$message]]);
        }
    }

    /**
     * Garante que client_id existe e, se pedido, guarda o cliente novo na lista de clientes.
     *
     * @param array<string,mixed> $input
     */
    private function resolveClient(DocumentData $data, array $input): void
    {
        $clientId = $data->fields['client_id'] ?? null;
        if ($clientId !== null && $this->clients->find((int) $clientId) === null) {
            $clientId = null;
        }

        if ($clientId === null && !empty($input['save_client']) && trim((string) ($data->fields['party_name'] ?? '')) !== '') {
            $clientId = $this->clients->create([
                'name'    => (string) $data->fields['party_name'],
                'nuit'    => (string) ($data->fields['party_nuit'] ?? ''),
                'address' => (string) ($data->fields['party_address'] ?? ''),
                'city'    => (string) ($data->fields['party_city'] ?? ''),
                'mobile'  => (string) ($data->fields['party_mobile'] ?? ''),
                'phone'   => (string) ($data->fields['party_phone'] ?? ''),
                'email'   => (string) ($data->fields['party_email'] ?? ''),
            ]);
            $this->audit->log('client_create', 'client', $clientId, (string) $data->fields['party_name']);
        }

        $data->fields['client_id'] = $clientId;
    }
}
