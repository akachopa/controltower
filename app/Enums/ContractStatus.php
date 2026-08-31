<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ContractStatus: string
{
    use HasLabel;

    case Active = 'ACTIVE';
    case Paused = 'PAUSED';
    case Ended = 'ENDED';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Paused => 'Paused',
            self::Ended => 'Ended',
        };
    }
}
