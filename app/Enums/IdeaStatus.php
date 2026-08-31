<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum IdeaStatus: string
{
    use HasLabel;

    case Captured = 'CAPTURED';
    case Validate = 'VALIDATE';
    case Approved = 'APPROVED';
    case Parked = 'PARKED';
    case Rejected = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::Captured => 'Captured',
            self::Validate => 'Validate',
            self::Approved => 'Approved',
            self::Parked => 'Parked',
            self::Rejected => 'Rejected',
        };
    }
}
