<?php

declare(strict_types=1);

namespace App\Modules\Documents\Services;

use App\Support\Money;

/** Cálculo dos totais de um documento (tudo em inteiros). */
final class DocumentTotals
{
    /**
     * Regra da factura original: base = subtotal − descontos; IVA = base × taxa; total = base + IVA.
     *
     * @param list<array{line_total:int}> $items
     * @return array{subtotal:int,discount_commercial:int,discount_financial:int,tax_base:int,vat_amount:int,total:int}
     */
    public static function compute(array $items, int $discountCommercial, int $discountFinancial, int $vatRateBp): array
    {
        $subtotal = array_sum(array_column($items, 'line_total'));
        $base = max(0, $subtotal - $discountCommercial - $discountFinancial);
        $vat = Money::percentOf($base, $vatRateBp);

        return [
            'subtotal'            => $subtotal,
            'discount_commercial' => $discountCommercial,
            'discount_financial'  => $discountFinancial,
            'tax_base'            => $base,
            'vat_amount'          => $vat,
            'total'               => $base + $vat,
        ];
    }
}
