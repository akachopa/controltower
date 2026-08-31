<?php

namespace Database\Factories;

use App\Enums\PriorityLane;
use App\Enums\ProjectCategory;
use App\Enums\ProjectHealth;
use App\Enums\ProjectStage;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'description' => fake()->sentence(),
            'category' => ProjectCategory::ClientProject,
            'stage' => ProjectStage::Delivery,
            'priority_lane' => PriorityLane::Deliver,
            'health' => ProjectHealth::Green,
            'health_reason' => 'Next action jelas, tidak overdue, tidak ada blocker kritis',
            'strategic_importance' => 50,
            'owner_user_id' => User::factory(),
            'last_activity_at' => now(),
            'stage_changed_at' => now(),
            'is_private' => true,
            'is_archived' => false,
        ];
    }
}
