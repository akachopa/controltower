<?php

namespace Database\Factories;

use App\Enums\ReceivableStatus;
use App\Models\Project;
use App\Models\Receivable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Receivable>
 */
class ReceivableFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'description' => fake()->sentence(),
            'amount' => 5_000_000,
            'status' => ReceivableStatus::Expected,
            'paid_amount' => 0,
        ];
    }
}
