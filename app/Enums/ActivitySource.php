<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ActivitySource: string
{
    use HasLabel;

    case System = 'SYSTEM';
    case Manual = 'MANUAL';

    public function label(): string
    {
        return match ($this) {
            self::System => 'System',
            self::Manual => 'Manual',
        };
    }
}
