<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ActionStatus: string
{
    use HasLabel;

    case Open = 'OPEN';
    case InProgress = 'IN_PROGRESS';
    case Waiting = 'WAITING';
    case Done = 'DONE';
    case Cancelled = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In Progress',
            self::Waiting => 'Waiting',
            self::Done => 'Done',
            self::Cancelled => 'Cancelled',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Open, self::InProgress], true);
    }
}
