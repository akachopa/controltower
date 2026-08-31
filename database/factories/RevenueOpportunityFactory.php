<?php

namespace Database\Factories;

use App\Enums\OpportunityStage;
use App\Enums\OpportunityType;
use App\Models\Project;
use App\Models\RevenueOpportunity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RevenueOpportunity>
 */
class RevenueOpportunityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'type' => OpportunityType::Retainer,
            'potential_mrr' => 2_000_000,
            'probability' => 50,
            'stage' => OpportunityStage::Negotiation,
        ];
    }
}
