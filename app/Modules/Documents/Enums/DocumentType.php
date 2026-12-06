<?php

declare(strict_types=1);

namespace App\Modules\Documents\Enums;

/** Espécies de documento suportadas. */
enum DocumentType: string
{
    case Invoice = 'invoice';
    case Receipt = 'receipt';
    case Delivery = 'delivery';

    public function singular(): string
    {
        return match ($this) {
            self::Invoice  => 'Factura',
            self::Receipt  => 'Recibo',
            self::Delivery => 'Nota de Entrega',
        };
    }

    public function plural(): string
    {
        return match ($this) {
            self::Invoice  => 'Facturas',
            self::Receipt  => 'Recibos',
            self::Delivery => 'Notas de Entrega',
        };
    }

    /** Prefixo dos nomes de rota, ex.: "invoices" => invoices.show */
    public function routeBase(): string
    {
        return match ($this) {
            self::Invoice  => 'invoices',
            self::Receipt  => 'receipts',
            self::Delivery => 'deliveries',
        };
    }

    public function path(): string
    {
        return match ($this) {
            self::Invoice  => '/facturas',
            self::Receipt  => '/recibos',
            self::Delivery => '/entregas',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Invoice  => 'invoice',
            self::Receipt  => 'receipt',
            self::Delivery => 'delivery',
        };
    }

    /** O documento tem valores monetários (e, portanto, totais)? */
    public function hasValues(): bool
    {
        return $this !== self::Delivery;
    }

    public function isFeminine(): bool
    {
        return $this !== self::Receipt;
    }

    /** Escolhe a forma feminina/masculina: gender('Nova', 'Novo'). */
    public function gender(string $feminine, string $masculine): string
    {
        return $this->isFeminine() ? $feminine : $masculine;
    }

    /** Por onde a numeração é reiniciada: facturas por ano; os restantes são contínuos. */
    public function resetsYearly(): bool
    {
        return $this === self::Invoice;
    }
}
