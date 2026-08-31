<?php

namespace Tests\Unit;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStage;
use App\Models\FinancialGoal;
use App\Models\Project;
use App\Models\User;
use App\Services\StageTransitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DomainRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_financial_goal_progress_and_remaining(): void
    {
        $goal = FinancialGoal::factory()->create([
            'target_amount' => 50_000_000,
            'current_amount' => 10_000_000,
        ]);

        $this->assertSame(40_000_000, $goal->remainingAmount());
        $this->assertSame(20.0, $goal->progressPercent());

        $empty = FinancialGoal::factory()->create([
            'target_amount' => 360_000_000,
            'current_amount' => null,
        ]);

        $this->assertSame(360_000_000, $empty->remainingAmount());
        $this->assertNull($empty->progressPercent());
    }

    public function test_seed_combined_goals_are_410_million(): void
    {
        $this->seed();

        $this->assertSame(410_000_000, (int) FinancialGoal::query()->sum('target_amount'));
    }

    public function test_stage_transition_records_change(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create([
            'owner_user_id' => $user->id,
            'stage' => ProjectStage::Delivery,
            'category' => ProjectCategory::ClientRecurring,
        ]);

        app(StageTransitionService::class)->transition(
            $project,
            ProjectStage::Collection,
            $user,
            false,
            'Siap tagih',
        );

        $this->assertSame(ProjectStage::Collection, $project->fresh()->stage);
        $this->assertDatabaseHas('project_activity', [
            'project_id' => $project->id,
            'type' => 'STAGE_CHANGED',
        ]);
        $this->assertDatabaseHas('project_decisions', [
            'project_id' => $project->id,
            'reason' => 'Siap tagih',
        ]);
    }
}
