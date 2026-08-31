<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum WaitingType: string
{
    use HasLabel;

    case Client = 'CLIENT';
    case Payment = 'PAYMENT';
    case Review = 'REVIEW';
    case Team = 'TEAM';
    case Data = 'DATA';
    case Decision = 'DECISION';
    case Vendor = 'VENDOR';
    case Other = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::Client => 'Client',
            self::Payment => 'Payment',
            self::Review => 'Review',
            self::Team => 'Team',
            self::Data => 'Data',
            self::Decision => 'Decision',
            self::Vendor => 'Vendor',
            self::Other => 'Lainnya',
        };
    }
}
