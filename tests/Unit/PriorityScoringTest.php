<?php

namespace Tests\Unit;

use App\Enums\ActionType;
use App\Enums\EffortLevel;
use App\Enums\PriorityLane;
use App\Enums\ProjectCategory;
use App\Enums\ProjectHealth;
use App\Enums\ProjectStage;
use App\Models\Project;
use App\Models\ProjectAction;
use App\Models\User;
use App\Services\PriorityScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriorityScoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_collection_ready_has_maximum_cash_proximity(): void
    {
        [$project, $action] = $this->makeProject(
            ProjectStage::Collection,
            PriorityLane::Collect,
            ActionType::Collect,
        );

        $score = app(PriorityScoringService::class)->score($project, $action);

        $this->assertSame(100, $score['cash_proximity']);
        $this->assertContains('dekat dengan pembayaran', $score['why_now']);
    }

    public function test_parked_experiment_has_zero_or_low_cash_proximity(): void
    {
        [$project, $action] = $this->makeProject(
            ProjectStage::Parked,
            PriorityLane::Park,
            ActionType::Decide,
            ProjectCategory::ProductExperiment,
        );

        $score = app(PriorityScoringService::class)->score($project, $action);

        $this->assertSame(0, $score['cash_proximity']);
        $this->assertLessThan(25, $score['priority_score']);
    }

    public function test_protect_recurring_yellow_is_important_protection(): void
    {
        [$project, $action] = $this->makeProject(
            ProjectStage::Recurring,
            PriorityLane::Protect,
            ActionType::Fix,
            ProjectCategory::ClientRecurring,
            ProjectHealth::Yellow,
        );

        $score = app(PriorityScoringService::class)->score($project, $action);

        $this->assertSame(85, $score['cash_proximity']);
        $this->assertSame(100, $score['recurring_protection']);
    }

    public function test_overdue_sets_urgency_to_100(): void
    {
        $service = app(PriorityScoringService::class);

        $this->assertTrue($service->isOverdue(now()->subHour()));
        $this->assertSame(100, $service->urgency(now()->subHour()));
        $this->assertSame(95, $service->urgency(now()->endOfDay()));
        $this->assertSame(30, $service->urgency(null));
    }

    public function test_effort_penalty_matches_spec(): void
    {
        $service = app(PriorityScoringService::class);

        $this->assertSame(0, $service->effortPenalty(EffortLevel::FifteenMin));
        $this->assertSame(2, $service->effortPenalty(EffortLevel::OneHour));
        $this->assertSame(5, $service->effortPenalty(EffortLevel::HalfDay));
        $this->assertSame(8, $service->effortPenalty(EffortLevel::OneDay));
        $this->assertSame(12, $service->effortPenalty(EffortLevel::MultiDay));
        $this->assertSame(15, $service->effortPenalty(EffortLevel::Unknown));
    }

    /**
     * @return array{0: Project, 1: ProjectAction}
     */
    private function makeProject(
        ProjectStage $stage,
        PriorityLane $lane,
        ActionType $type,
        ProjectCategory $category = ProjectCategory::ClientProject,
        ProjectHealth $health = ProjectHealth::Green,
    ): array {
        $user = User::factory()->create();
        $project = Project::factory()->create([
            'owner_user_id' => $user->id,
            'stage' => $stage,
            'priority_lane' => $lane,
            'category' => $category,
            'health' => $health,
        ]);
        $action = ProjectAction::factory()->create([
            'project_id' => $project->id,
            'owner_user_id' => $user->id,
            'type' => $type,
            'effort_level' => EffortLevel::OneHour,
            'due_at' => $type === ActionType::Collect ? now()->subDay() : now()->addDay(),
        ]);
        $project->setRelation('primaryNextAction', $action);
        $project->setRelation('waitingItems', collect());
        $project->setRelation('contracts', collect());
        $project->setRelation('opportunities', collect());
        $project->setRelation('receivables', collect());

        return [$project, $action];
    }
}
