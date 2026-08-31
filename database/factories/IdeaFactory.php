<?php

namespace Database\Factories;

use App\Enums\IdeaStatus;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Idea>
 */
class IdeaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'problem' => fake()->sentence(),
            'status' => IdeaStatus::Captured,
            'paying_customer_exists' => false,
            'requested_by_client' => false,
            'validated_demand' => false,
            'significant_cost_reduction' => false,
        ];
    }
}
