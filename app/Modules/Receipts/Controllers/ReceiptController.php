<?php

declare(strict_types=1);

namespace App\Modules\Receipts\Controllers;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Support\NumberToWords;
use App\Modules\Documents\Controllers\DocumentController;
use App\Modules\Documents\Enums\DocumentType;
use App\Modules\Documents\Services\DocumentContext;
use App\Modules\Receipts\Services\ReceiptHandler;

final class ReceiptController extends DocumentController
{
    public function __construct(DocumentContext $ctx, private ReceiptHandler $receipts)
    {
        parent::__construct($ctx, $receipts);
    }

    protected function module(): string
    {
        return 'Receipts';
    }

    protected function newFormValues(Request $request): array
    {
        $invoiceId = (int) $request->query('factura', 0);
        $invoice = $invoiceId > 0 ? $this->ctx->documents->find($invoiceId, DocumentType::Invoice) : null;

        if ($invoice !== null && $invoice['status'] === 'issued') {
            return $this->receipts->fromInvoice($invoice, $this->ctx->documents->items($invoiceId), $this->actor());
        }

        return parent::newFormValues($request);
    }

    protected function showExtras(array $document): array
    {
        $invoice = $document['related_id'] !== null ? $this->ctx->documents->find((int) $document['related_id'], DocumentType::Invoice) : null;

        return ['invoice' => $invoice];
    }

    /** Valor por extenso (JSON) para pré-visualização no formulário. */
    public function words(Request $request): Response
    {
        $cents = (int) $request->query('total', 0);

        return $this->json(['words' => $cents > 0 ? NumberToWords::currency($cents) : '']);
    }
}
