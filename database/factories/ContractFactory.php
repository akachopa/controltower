<?php

namespace Database\Factories;

use App\Enums\BillingCycle;
use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Models\Contract;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contract>
 */
class ContractFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'contract_type' => ContractType::RecurringMonthly,
            'tracked_net_amount' => 3_000_000,
            'billing_cycle' => BillingCycle::Monthly,
            'status' => ContractStatus::Active,
            'starts_at' => now()->subMonth(),
        ];
    }
}
