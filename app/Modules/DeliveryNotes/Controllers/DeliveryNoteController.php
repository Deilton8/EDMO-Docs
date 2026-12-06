<?php

declare(strict_types=1);

namespace App\Modules\DeliveryNotes\Controllers;

use App\Core\Http\Request;
use App\Modules\DeliveryNotes\Services\DeliveryNoteHandler;
use App\Modules\Documents\Controllers\DocumentController;
use App\Modules\Documents\Enums\DocumentType;
use App\Modules\Documents\Services\DocumentContext;

final class DeliveryNoteController extends DocumentController
{
    public function __construct(DocumentContext $ctx, private DeliveryNoteHandler $notes)
    {
        parent::__construct($ctx, $notes);
    }

    protected function module(): string
    {
        return 'DeliveryNotes';
    }

    protected function newFormValues(Request $request): array
    {
        $invoiceId = (int) $request->query('factura', 0);
        $invoice = $invoiceId > 0 ? $this->ctx->documents->find($invoiceId, DocumentType::Invoice) : null;

        if ($invoice !== null && $invoice['status'] === 'issued') {
            return $this->notes->fromInvoice($invoice, $this->ctx->documents->items($invoiceId), $this->actor());
        }

        return parent::newFormValues($request);
    }

    protected function showExtras(array $document): array
    {
        $invoice = $document['related_id'] !== null ? $this->ctx->documents->find((int) $document['related_id'], DocumentType::Invoice) : null;

        return ['invoice' => $invoice];
    }
}
