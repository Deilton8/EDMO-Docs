<?php

declare(strict_types=1);

namespace App\Modules\Documents\Services;

/**
 * Documento já validado e normalizado, pronto a persistir.
 *
 * $fields usa nomes de colunas da tabela `documents`; valores monetários em centavos,
 * quantidades em milésimos e `data` como array (guardado em JSON).
 *
 * @phpstan-type Item array{description:string,quantity:int,unit:string,unit_price:int,line_total:int}
 */
final class DocumentData
{
    /**
     * @param array<string,mixed> $fields
     * @param list<array{description:string,quantity:int,unit:string,unit_price:int,line_total:int}> $items
     */
    public function __construct(public array $fields, public array $items)
    {
    }

    /**
     * @param array<string,mixed> $document documento já hidratado pelo repositório
     * @param list<array<string,mixed>> $items
     */
    public static function fromStored(array $document, array $items): self
    {
        $columns = DocumentColumns::WRITABLE;
        $fields = array_intersect_key($document, array_flip($columns));

        $normalized = array_map(static fn (array $i): array => [
            'description' => (string) $i['description'],
            'quantity'    => (int) $i['quantity'],
            'unit'        => (string) $i['unit'],
            'unit_price'  => (int) $i['unit_price'],
            'line_total'  => (int) $i['line_total'],
        ], $items);

        return new self($fields, $normalized);
    }
}
