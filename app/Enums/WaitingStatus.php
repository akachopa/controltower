<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum WaitingStatus: string
{
    use HasLabel;

    case Open = 'OPEN';
    case FollowUpDue = 'FOLLOW_UP_DUE';
    case Stale = 'STALE';
    case Snoozed = 'SNOOZED';
    case Resolved = 'RESOLVED';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::FollowUpDue => 'Follow-up due',
            self::Stale => 'Stale',
            self::Snoozed => 'Snoozed',
            self::Resolved => 'Resolved',
        };
    }

    public function isOpen(): bool
    {
        return $this !== self::Resolved;
    }
}
