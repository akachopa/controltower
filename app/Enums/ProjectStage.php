<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ProjectStage: string
{
    use HasLabel;

    case Idea = 'IDEA';
    case Opportunity = 'OPPORTUNITY';
    case Committed = 'COMMITTED';
    case Delivery = 'DELIVERY';
    case InternalReview = 'INTERNAL_REVIEW';
    case ClientReview = 'CLIENT_REVIEW';
    case Waiting = 'WAITING';
    case Collection = 'COLLECTION';
    case Recurring = 'RECURRING';
    case Parked = 'PARKED';
    case Closed = 'CLOSED';

    public function label(): string
    {
        return match ($this) {
            self::Idea => 'Idea',
            self::Opportunity => 'Opportunity',
            self::Committed => 'Committed',
            self::Delivery => 'Delivery',
            self::InternalReview => 'Internal Review',
            self::ClientReview => 'Client Review',
            self::Waiting => 'Waiting',
            self::Collection => 'Collection',
            self::Recurring => 'Recurring',
            self::Parked => 'Parked',
            self::Closed => 'Closed',
        };
    }

    public function isInactive(): bool
    {
        return in_array($this, [self::Parked, self::Closed, self::Idea], true);
    }
}
