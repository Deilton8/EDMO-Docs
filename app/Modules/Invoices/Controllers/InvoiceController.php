<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Controllers;

use App\Modules\Documents\Controllers\DocumentController;
use App\Modules\Documents\Enums\DocumentType;
use App\Modules\Documents\Services\DocumentContext;
use App\Modules\Invoices\Services\InvoiceHandler;

final class InvoiceController extends DocumentController
{
    public function __construct(DocumentContext $ctx, InvoiceHandler $handler)
    {
        parent::__construct($ctx, $handler);
    }

    protected function module(): string
    {
        return 'Invoices';
    }

    protected function showExtras(array $document): array
    {
        $id = (int) $document['id'];

        return [
            'paid'       => $this->ctx->documents->paidTotal($id),
            'receipts'   => $this->ctx->documents->linked($id, DocumentType::Receipt),
            'deliveries' => $this->ctx->documents->linked($id, DocumentType::Delivery),
        ];
    }
}
