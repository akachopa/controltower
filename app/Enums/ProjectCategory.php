<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ProjectCategory: string
{
    use HasLabel;

    case ClientProject = 'CLIENT_PROJECT';
    case ClientRecurring = 'CLIENT_RECURRING';
    case InternalResponsibility = 'INTERNAL_RESPONSIBILITY';
    case Opportunity = 'OPPORTUNITY';
    case ProductExperiment = 'PRODUCT_EXPERIMENT';
    case CommunityResponsibility = 'COMMUNITY_RESPONSIBILITY';
    case Team = 'TEAM';

    public function label(): string
    {
        return match ($this) {
            self::ClientProject => 'Client Project',
            self::ClientRecurring => 'Client Recurring',
            self::InternalResponsibility => 'Internal',
            self::Opportunity => 'Opportunity',
            self::ProductExperiment => 'Experiment',
            self::CommunityResponsibility => 'Community',
            self::Team => 'Team',
        };
    }

    public function isDevelopment(): bool
    {
        return in_array($this, [self::ClientProject, self::ProductExperiment], true);
    }
}
