<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ContractType: string
{
    use HasLabel;

    case RecurringMonthly = 'RECURRING_MONTHLY';
    case OneOff = 'ONE_OFF';
    case NonBusiness = 'NON_BUSINESS';

    public function label(): string
    {
        return match ($this) {
            self::RecurringMonthly => 'Recurring monthly',
            self::OneOff => 'One-off',
            self::NonBusiness => 'Non-business',
        };
    }
}
