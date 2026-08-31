<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum PriorityLane: string
{
    use HasLabel;

    case Collect = 'COLLECT';
    case Protect = 'PROTECT';
    case Close = 'CLOSE';
    case Deliver = 'DELIVER';
    case Management = 'MANAGEMENT';
    case Experiment = 'EXPERIMENT';
    case Park = 'PARK';

    public function label(): string
    {
        return match ($this) {
            self::Collect => 'Collect',
            self::Protect => 'Protect',
            self::Close => 'Close',
            self::Deliver => 'Deliver',
            self::Management => 'Management',
            self::Experiment => 'Experiment',
            self::Park => 'Park',
        };
    }
}
