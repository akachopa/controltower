<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ActionType: string
{
    use HasLabel;

    case Do = 'DO';
    case Review = 'REVIEW';
    case FollowUp = 'FOLLOW_UP';
    case Decide = 'DECIDE';
    case Collect = 'COLLECT';
    case Deliver = 'DELIVER';
    case Fix = 'FIX';
    case Meeting = 'MEETING';
    case Delegate = 'DELEGATE';
    case Wait = 'WAIT';

    public function label(): string
    {
        return match ($this) {
            self::Do => 'Do',
            self::Review => 'Review',
            self::FollowUp => 'Follow-up',
            self::Decide => 'Decide',
            self::Collect => 'Collect',
            self::Deliver => 'Deliver',
            self::Fix => 'Fix',
            self::Meeting => 'Meeting',
            self::Delegate => 'Delegate',
            self::Wait => 'Wait',
        };
    }
}
