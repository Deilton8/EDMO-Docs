<?php

declare(strict_types=1);

namespace App\Modules\Documents\Enums;

enum DocumentStatus: string
{
    case Draft = 'draft';
    case Issued = 'issued';
    case Cancelled = 'cancelled';

    public function label(DocumentType $type): string
    {
        return match ($this) {
            self::Draft     => 'Rascunho',
            self::Issued    => $type->gender('Emitida', 'Emitido'),
            self::Cancelled => $type->gender('Anulada', 'Anulado'),
        };
    }

    /** Sufixo da classe CSS do emblema. */
    public function tone(): string
    {
        return match ($this) {
            self::Draft     => 'neutral',
            self::Issued    => 'success',
            self::Cancelled => 'danger',
        };
    }
}
