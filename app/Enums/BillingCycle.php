<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum BillingCycle: string
{
    use HasLabel;

    case Monthly = 'MONTHLY';
    case Yearly = 'YEARLY';
    case OneOff = 'ONE_OFF';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Bulanan',
            self::Yearly => 'Tahunan',
            self::OneOff => 'Sekali',
        };
    }
}
