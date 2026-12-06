<?php

declare(strict_types=1);

namespace App\Modules\Documents\Services;

/** Colunas editáveis de `documents` (lista fechada: nunca vêm do utilizador). */
final class DocumentColumns
{
    public const WRITABLE = [
        'issue_date', 'due_date', 'client_id', 'related_id',
        'party_name', 'party_nuit', 'party_address', 'party_city', 'party_mobile', 'party_phone', 'party_email',
        'currency', 'vat_rate_bp',
        'discount_commercial', 'discount_financial', 'subtotal', 'tax_base', 'vat_amount', 'total',
        'notes', 'data',
    ];

    /** Colunas DECIMAL(…,2): em PHP são centavos. */
    public const MONEY = ['discount_commercial', 'discount_financial', 'subtotal', 'tax_base', 'vat_amount', 'total'];
}
