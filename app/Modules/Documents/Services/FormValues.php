<?php

declare(strict_types=1);

namespace App\Modules\Documents\Services;

use App\Support\Money;

/** Converte documentos guardados em valores de formulário (texto formatado em pt-MZ). */
final class FormValues
{
    /**
     * @param array<string,mixed> $document
     * @return array<string,mixed>
     */
    public static function party(array $document): array
    {
        return [
            'client_id'     => $document['client_id'] ?? '',
            'party_name'    => $document['party_name'] ?? '',
            'party_nuit'    => $document['party_nuit'] ?? '',
            'party_address' => $document['party_address'] ?? '',
            'party_city'    => $document['party_city'] ?? '',
            'party_mobile'  => $document['party_mobile'] ?? '',
            'party_phone'   => $document['party_phone'] ?? '',
            'party_email'   => $document['party_email'] ?? '',
        ];
    }

    /** Linha em branco para formulários novos. @return array<string,list<string>> */
    public static function blankItems(): array
    {
        return ['item_description' => [''], 'item_quantity' => ['1'], 'item_unit' => [''], 'item_price' => ['']];
    }

    /**
     * @param list<array<string,mixed>> $items
     * @return array<string,list<string>>
     */
    public static function items(array $items): array
    {
        if ($items === []) {
            return self::blankItems();
        }

        return [
            'item_description' => array_map(static fn (array $i): string => (string) $i['description'], $items),
            'item_quantity'    => array_map(static fn (array $i): string => Money::formatQuantity((int) $i['quantity']), $items),
            'item_unit'        => array_map(static fn (array $i): string => (string) $i['unit'], $items),
            'item_price'       => array_map(static fn (array $i): string => Money::format((int) $i['unit_price']), $items),
        ];
    }

    /**
     * @param list<array{label:string,value:string}> $extras
     * @return array<string,list<string>>
     */
    public static function extras(array $extras, string $prefix): array
    {
        return [
            $prefix . '_label' => array_column($extras, 'label'),
            $prefix . '_value' => array_column($extras, 'value'),
        ];
    }
}
