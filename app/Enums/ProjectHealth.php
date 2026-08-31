<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ProjectHealth: string
{
    use HasLabel;

    case Green = 'GREEN';
    case Yellow = 'YELLOW';
    case Red = 'RED';

    public function label(): string
    {
        return match ($this) {
            self::Green => 'Green',
            self::Yellow => 'Yellow',
            self::Red => 'Red',
        };
    }
}
