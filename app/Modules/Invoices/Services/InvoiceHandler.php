<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Services;

use App\Core\Exceptions\ValidationException;
use App\Modules\Documents\Contracts\DocumentTypeHandler;
use App\Modules\Documents\Enums\DocumentType;
use App\Modules\Documents\Services\DocumentData;
use App\Modules\Documents\Services\DocumentTotals;
use App\Modules\Documents\Services\FormParser;
use App\Modules\Documents\Services\FormValues;
use App\Modules\Settings\Services\SettingsService;
use App\Support\Format;
use App\Support\Money;

/**
 * Regras da Factura: IVA, descontos comercial e financeiro, vencimento e condições de pagamento.
 * (Cálculo: base = subtotal − descontos; IVA = base × taxa; total = base + IVA.)
 */
final class InvoiceHandler implements DocumentTypeHandler
{
    public function __construct(private SettingsService $settings)
    {
    }

    public function type(): DocumentType
    {
        return DocumentType::Invoice;
    }

    public function defaults(array $actor): array
    {
        $today = Format::today();

        return [
            'client_id' => '', 'party_name' => '', 'party_nuit' => '', 'party_address' => '',
            'party_city' => 'Maputo', 'party_mobile' => '', 'party_phone' => '', 'party_email' => '',
            'issue_date'          => $today,
            'due_date'            => Format::addDays($today, (int) $this->settings->get('due_days')),
            'payment_terms'       => '',
            'vat_rate'            => $this->settings->get('vat_rate'),
            'discount_commercial' => '0,00',
            'discount_financial'  => '0,00',
            'notes'               => '',
        ] + FormValues::blankItems();
    }

    public function build(array $input, array $actor): DocumentData
    {
        $form = new FormParser($input);

        $party = $form->party();
        $issueDate = $form->date('issue_date', 'a data da factura');
        $dueDate = $form->date('due_date', 'o vencimento', false);
        if ($issueDate !== null && $dueDate !== null && $dueDate < $issueDate) {
            $form->error('due_date', 'O vencimento não pode ser anterior à data da factura.');
        }

        $terms = $form->text('payment_terms', 120, 'as condições de pagamento');
        $vatRate = $form->rate('vat_rate', 'A taxa de IVA', Money::parseRate($this->settings->get('vat_rate')) ?? 1600);
        $discountCommercial = $form->money('discount_commercial', 'O desconto comercial');
        $discountFinancial = $form->money('discount_financial', 'O desconto financeiro');
        $notes = $form->text('notes', 2000, 'as observações', false, true);
        $items = $form->items(true, false);

        $totals = DocumentTotals::compute($items, $discountCommercial, $discountFinancial, $vatRate);
        if ($discountCommercial + $discountFinancial > $totals['subtotal']) {
            $form->error('discount_commercial', 'Os descontos não podem ser superiores ao subtotal.');
        }
        if ($totals['total'] > Money::MAX_TOTAL_CENTS) {
            $form->error('items', 'O valor total excede o limite permitido.');
        }
        $form->throwIfFailed();

        return new DocumentData(
            $party + $totals + [
                'issue_date'  => $issueDate,
                'due_date'    => $dueDate,
                'related_id'  => null,
                'currency'    => $this->settings->get('currency'),
                'vat_rate_bp' => $vatRate,
                'notes'       => $notes,
                'data'        => ['payment_terms' => $terms],
            ],
            $items
        );
    }

    public function assertIssuable(DocumentData $data): void
    {
        $errors = [];
        if (trim((string) ($data->fields['party_name'] ?? '')) === '') {
            $errors['party_name'][] = 'Indique o nome do cliente para emitir a factura.';
        }
        if ($data->items === []) {
            $errors['items'][] = 'Adicione pelo menos um item com descrição e quantidade válidas.';
        }
        if ($errors !== []) {
            throw new ValidationException($errors);
        }
    }

    public function toFormValues(array $document, array $items): array
    {
        return FormValues::party($document) + [
            'issue_date'          => $document['issue_date'],
            'due_date'            => $document['due_date'] ?? '',
            'payment_terms'       => $document['data']['payment_terms'] ?? '',
            'vat_rate'            => Money::formatRate((int) $document['vat_rate_bp']),
            'discount_commercial' => Money::format((int) $document['discount_commercial']),
            'discount_financial'  => Money::format((int) $document['discount_financial']),
            'notes'               => $document['notes'] ?? '',
        ] + FormValues::items($items);
    }
}
