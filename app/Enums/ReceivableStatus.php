<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ReceivableStatus: string
{
    use HasLabel;

    case Draft = 'DRAFT';
    case Expected = 'EXPECTED';
    case Issued = 'ISSUED';
    case Partial = 'PARTIAL';
    case Paid = 'PAID';
    case Overdue = 'OVERDUE';
    case Cancelled = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Expected => 'Expected',
            self::Issued => 'Issued',
            self::Partial => 'Partial',
            self::Paid => 'Paid',
            self::Overdue => 'Overdue',
            self::Cancelled => 'Cancelled',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [
            self::Draft,
            self::Expected,
            self::Issued,
            self::Partial,
            self::Overdue,
        ], true);
    }
}
