<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum OpportunityStage: string
{
    use HasLabel;

    case Lead = 'LEAD';
    case Qualified = 'QUALIFIED';
    case Proposal = 'PROPOSAL';
    case Negotiation = 'NEGOTIATION';
    case Won = 'WON';
    case Lost = 'LOST';

    public function label(): string
    {
        return match ($this) {
            self::Lead => 'Lead',
            self::Qualified => 'Qualified',
            self::Proposal => 'Proposal',
            self::Negotiation => 'Negotiation',
            self::Won => 'Won',
            self::Lost => 'Lost',
        };
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Won, self::Lost], true);
    }
}
