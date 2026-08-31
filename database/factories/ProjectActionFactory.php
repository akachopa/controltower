<?php

namespace Database\Factories;

use App\Enums\ActionStatus;
use App\Enums\ActionType;
use App\Enums\ActivitySource;
use App\Enums\EffortLevel;
use App\Models\Project;
use App\Models\ProjectAction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectAction>
 */
class ProjectActionFactory extends Factory
{
    protected $model = ProjectAction::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'title' => fake()->sentence(6),
            'type' => ActionType::Do,
            'status' => ActionStatus::Open,
            'owner_user_id' => User::factory(),
            'effort_level' => EffortLevel::OneHour,
            'is_primary' => false,
            'source' => ActivitySource::Manual,
        ];
    }

    public function primary(): static
    {
        return $this->state(fn (): array => ['is_primary' => true]);
    }
}
