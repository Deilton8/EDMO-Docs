<?php

declare(strict_types=1);

namespace App\Modules\Receipts\Services;

use App\Core\Exceptions\ValidationException;
use App\Modules\Documents\Contracts\DocumentTypeHandler;
use App\Modules\Documents\Enums\DocumentType;
use App\Modules\Documents\Repositories\DocumentRepository;
use App\Modules\Documents\Services\DocumentData;
use App\Modules\Documents\Services\DocumentTotals;
use App\Modules\Documents\Services\FormParser;
use App\Modules\Documents\Services\FormValues;
use App\Modules\Settings\Services\SettingsService;
use App\Support\Format;
use App\Support\Money;
use App\Support\NumberToWords;

/**
 * Regras do Recibo: ligação opcional a uma factura, forma de pagamento, valor por extenso
 * gerado automaticamente e IVA acrescentado ao subtotal (TOTAL RECEBIDO = SUB + IVA).
 */
final class ReceiptHandler implements DocumentTypeHandler
{
    public const PAYMENT_METHODS = ['Numerário', 'Transferência bancária', 'Cheque', 'M-Pesa', 'e-Mola', 'mKesh', 'Cartão (POS)'];

    public function __construct(private SettingsService $settings, private DocumentRepository $documents)
    {
    }

    public function type(): DocumentType
    {
        return DocumentType::Receipt;
    }

    public function defaults(array $actor): array
    {
        return [
            'client_id' => '', 'party_name' => '', 'party_nuit' => '', 'party_address' => '',
            'party_city' => '', 'party_mobile' => '', 'party_phone' => '', 'party_email' => '',
            'issue_date'        => Format::today(),
            'related_id'        => '',
            'invoice_ref'       => '',
            'payment_method'    => 'Transferência bancária',
            'payment_reference' => '',
            'referente_a'       => '',
            'confirmation_note' => $this->settings->get('receipt_note'),
            'issued_by_name'    => (string) ($actor['name'] ?? ''),
            'vat_rate'          => $this->settings->get('vat_rate'),
        ] + FormValues::blankItems()
          + FormValues::extras([], 'extra_party')
          + FormValues::extras([], 'extra_detail');
    }

    /**
     * Pré-preenche um recibo a partir de uma factura emitida.
     *
     * @param array<string,mixed> $invoice
     * @param list<array<string,mixed>> $items
     * @param array<string,mixed> $actor
     * @return array<string,mixed>
     */
    public function fromInvoice(array $invoice, array $items, array $actor): array
    {
        return FormValues::party($invoice) + [
            'related_id'  => $invoice['id'],
            'vat_rate'    => Money::formatRate((int) $invoice['vat_rate_bp']),
            'referente_a' => 'Pagamento da Factura Nº ' . $invoice['number_label'],
        ] + FormValues::items($items) + $this->defaults($actor);
    }

    public function build(array $input, array $actor): DocumentData
    {
        $form = new FormParser($input);

        $party = $form->party();
        $issueDate = $form->date('issue_date', 'a data do recibo');
        $vatRate = $form->rate('vat_rate', 'A taxa de IVA', Money::parseRate($this->settings->get('vat_rate')) ?? 1600);
        $items = $form->items(true, false);

        $relatedId = $form->positiveInt('related_id');
        $invoiceRef = $form->text('invoice_ref', 60, 'a referência da factura');
        if ($relatedId !== null) {
            $invoice = $this->documents->find($relatedId, DocumentType::Invoice);
            if ($invoice === null || $invoice['status'] !== 'issued') {
                $form->error('related_id', 'A factura seleccionada não existe ou não está emitida.');
                $relatedId = null;
            } else {
                $invoiceRef = (string) $invoice['number_label'];
            }
        }

        $paymentMethod = $form->choice('payment_method', self::PAYMENT_METHODS, 'Numerário', 'A forma de pagamento');
        $paymentReference = $form->text('payment_reference', 120, 'a referência do pagamento');
        $referente = $form->text('referente_a', 500, 'o campo "Referente a"', false, true);
        $note = $form->text('confirmation_note', 500, 'a nota de confirmação', false, true);
        $issuedBy = $form->text('issued_by_name', 120, 'o nome de quem emite');

        $totals = DocumentTotals::compute($items, 0, 0, $vatRate);
        if ($totals['total'] > Money::MAX_TOTAL_CENTS) {
            $form->error('items', 'O valor total excede o limite permitido.');
        }
        $form->throwIfFailed();

        return new DocumentData(
            $party + $totals + [
                'issue_date'  => $issueDate,
                'due_date'    => null,
                'related_id'  => $relatedId,
                'currency'    => $this->settings->get('currency'),
                'vat_rate_bp' => $vatRate,
                'notes'       => null,
                'data'        => [
                    'invoice_ref'       => $invoiceRef,
                    'payment_method'    => $paymentMethod,
                    'payment_reference' => $paymentReference,
                    'referente_a'       => $referente,
                    'confirmation_note' => $note,
                    'issued_by_name'    => $issuedBy !== '' ? $issuedBy : (string) ($actor['name'] ?? ''),
                    'amount_words'      => NumberToWords::currency($totals['total']),
                    'extra_party'       => $form->extras('extra_party'),
                    'extra_detail'      => $form->extras('extra_detail'),
                ],
            ],
            $items
        );
    }

    public function assertIssuable(DocumentData $data): void
    {
        $errors = [];
        if (trim((string) ($data->fields['party_name'] ?? '')) === '') {
            $errors['party_name'][] = 'Indique o nome de quem pagou para emitir o recibo.';
        }
        if ($data->items === []) {
            $errors['items'][] = 'Adicione pelo menos um item à discriminação.';
        } elseif ((int) ($data->fields['total'] ?? 0) <= 0) {
            $errors['items'][] = 'O valor total do recibo tem de ser superior a zero.';
        }
        if ($errors !== []) {
            throw new ValidationException($errors);
        }
    }

    public function toFormValues(array $document, array $items): array
    {
        $data = $document['data'];

        return FormValues::party($document) + [
            'issue_date'        => $document['issue_date'],
            'related_id'        => $document['related_id'] ?? '',
            'invoice_ref'       => $data['invoice_ref'] ?? '',
            'payment_method'    => $data['payment_method'] ?? 'Numerário',
            'payment_reference' => $data['payment_reference'] ?? '',
            'referente_a'       => $data['referente_a'] ?? '',
            'confirmation_note' => $data['confirmation_note'] ?? '',
            'issued_by_name'    => $data['issued_by_name'] ?? '',
            'vat_rate'          => Money::formatRate((int) $document['vat_rate_bp']),
        ] + FormValues::items($items)
          + FormValues::extras($data['extra_party'] ?? [], 'extra_party')
          + FormValues::extras($data['extra_detail'] ?? [], 'extra_detail');
    }
}
