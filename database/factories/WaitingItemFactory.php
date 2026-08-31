<?php

namespace Database\Factories;

use App\Enums\WaitingStatus;
use App\Enums\WaitingType;
use App\Models\Project;
use App\Models\WaitingItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WaitingItem>
 */
class WaitingItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'waiting_for_type' => WaitingType::Client,
            'waiting_for_name' => fake()->name(),
            'waiting_since' => now()->subDays(2),
            'next_followup_at' => now()->addDay(),
            'followup_count' => 0,
            'stale_after_days' => 5,
            'status' => WaitingStatus::Open,
        ];
    }
}
