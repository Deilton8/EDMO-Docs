<?php

declare(strict_types=1);

namespace App\Modules\DeliveryNotes\Services;

use App\Core\Exceptions\ValidationException;
use App\Modules\Documents\Contracts\DocumentTypeHandler;
use App\Modules\Documents\Enums\DocumentType;
use App\Modules\Documents\Repositories\DocumentRepository;
use App\Modules\Documents\Services\DocumentData;
use App\Modules\Documents\Services\FormParser;
use App\Modules\Documents\Services\FormValues;
use App\Modules\Settings\Services\SettingsService;
use App\Support\Format;

/** Regras da Nota de Entrega: lista de bens e quantidades, sem valores monetários. */
final class DeliveryNoteHandler implements DocumentTypeHandler
{
    public function __construct(private SettingsService $settings, private DocumentRepository $documents)
    {
    }

    public function type(): DocumentType
    {
        return DocumentType::Delivery;
    }

    public function defaults(array $actor): array
    {
        return [
            'client_id' => '', 'party_name' => '', 'party_nuit' => '', 'party_address' => '',
            'party_city' => '', 'party_mobile' => '', 'party_phone' => '', 'party_email' => '',
            'issue_date'     => Format::today(),
            'related_id'     => '',
            'invoice_ref'    => '',
            'po_number'      => '',
            'delivery_place' => '',
            'delivered_by'   => (string) ($actor['name'] ?? ''),
            'notice_text'    => $this->settings->get('delivery_note'),
        ] + FormValues::blankItems()
          + FormValues::extras([], 'extra_party')
          + FormValues::extras([], 'extra_detail');
    }

    /**
     * Pré-preenche uma nota de entrega a partir de uma factura emitida (sem preços).
     *
     * @param array<string,mixed> $invoice
     * @param list<array<string,mixed>> $items
     * @param array<string,mixed> $actor
     * @return array<string,mixed>
     */
    public function fromInvoice(array $invoice, array $items, array $actor): array
    {
        return FormValues::party($invoice) + ['related_id' => $invoice['id']]
            + FormValues::items($items) + $this->defaults($actor);
    }

    public function build(array $input, array $actor): DocumentData
    {
        $form = new FormParser($input);

        $party = $form->party();
        $issueDate = $form->date('issue_date', 'a data da entrega');

        $relatedId = $form->positiveInt('related_id');
        $invoiceRef = '';
        if ($relatedId !== null) {
            $invoice = $this->documents->find($relatedId, DocumentType::Invoice);
            if ($invoice === null || $invoice['status'] !== 'issued') {
                $form->error('related_id', 'A factura seleccionada não existe ou não está emitida.');
                $relatedId = null;
            } else {
                $invoiceRef = (string) $invoice['number_label'];
            }
        }

        $poNumber = $form->text('po_number', 60, 'o número da PO');
        $place = $form->text('delivery_place', 255, 'o local de entrega');
        $deliveredBy = $form->text('delivered_by', 120, 'o nome de quem entrega');
        $notice = $form->text('notice_text', 600, 'a nota de aviso', false, true);
        $items = $form->items(false, true);
        $form->throwIfFailed();

        return new DocumentData(
            $party + [
                'issue_date'          => $issueDate,
                'due_date'            => null,
                'related_id'          => $relatedId,
                'currency'            => $this->settings->get('currency'),
                'vat_rate_bp'         => 0,
                'discount_commercial' => 0,
                'discount_financial'  => 0,
                'subtotal'            => 0,
                'tax_base'            => 0,
                'vat_amount'          => 0,
                'total'               => 0,
                'notes'               => null,
                'data'                => [
                    'invoice_ref'    => $invoiceRef,
                    'po_number'      => $poNumber,
                    'delivery_place' => $place,
                    'delivered_by'   => $deliveredBy !== '' ? $deliveredBy : (string) ($actor['name'] ?? ''),
                    'notice_text'    => $notice,
                    'extra_party'    => $form->extras('extra_party'),
                    'extra_detail'   => $form->extras('extra_detail'),
                ],
            ],
            $items
        );
    }

    public function assertIssuable(DocumentData $data): void
    {
        $errors = [];
        if (trim((string) ($data->fields['party_name'] ?? '')) === '') {
            $errors['party_name'][] = 'Indique o nome do cliente para emitir a nota de entrega.';
        }
        if ($data->items === []) {
            $errors['items'][] = 'Adicione pelo menos um item entregue.';
        }
        if ($errors !== []) {
            throw new ValidationException($errors);
        }
    }

    public function toFormValues(array $document, array $items): array
    {
        $data = $document['data'];

        return FormValues::party($document) + [
            'issue_date'     => $document['issue_date'],
            'related_id'     => $document['related_id'] ?? '',
            'invoice_ref'    => $data['invoice_ref'] ?? '',
            'po_number'      => $data['po_number'] ?? '',
            'delivery_place' => $data['delivery_place'] ?? '',
            'delivered_by'   => $data['delivered_by'] ?? '',
            'notice_text'    => $data['notice_text'] ?? '',
        ] + FormValues::items($items)
          + FormValues::extras($data['extra_party'] ?? [], 'extra_party')
          + FormValues::extras($data['extra_detail'] ?? [], 'extra_detail');
    }
}
