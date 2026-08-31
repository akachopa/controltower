<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum OpportunityType: string
{
    use HasLabel;

    case Retainer = 'RETAINER';
    case Project = 'PROJECT';
    case Subscription = 'SUBSCRIPTION';

    public function label(): string
    {
        return match ($this) {
            self::Retainer => 'Retainer',
            self::Project => 'Project',
            self::Subscription => 'Subscription',
        };
    }
}
