<?php

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Enums\DoneNextState;
use App\Enums\IdeaStatus;
use App\Enums\PriorityLane;
use App\Enums\ProjectCategory;
use App\Enums\ProjectStage;
use App\Enums\ReceivableStatus;
use App\Models\FinancialGoal;
use App\Models\Idea;
use App\Models\Payment;
use App\Models\Project;
use App\Models\ProjectAction;
use App\Models\Receivable;
use App\Models\User;
use App\Models\WaitingItem;
use App\Services\TodayPriorityService;
use Database\Seeders\PortfolioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ControlTowerWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_today_page(): void
    {
        $this->seed(PortfolioSeeder::class);
        $user = User::query()->where('email', 'robbi@controltower.test')->firstOrFail();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/today');

        $this->actingAs($user)->get('/today')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Today')
                ->has('top')
                ->where('kpis.active_mrr', 14_000_000)
                ->where('kpis.potential_mrr', 5_000_000));
    }

    public function test_parked_experiment_is_not_in_today(): void
    {
        $this->seed(PortfolioSeeder::class);
        $user = User::query()->where('email', 'robbi@controltower.test')->firstOrFail();

        $payload = app(TodayPriorityService::class)->build($user);
        $names = collect($payload['top'])->pluck('project_name');

        $this->assertFalse($names->contains('Japan Simplefun'));
        $this->assertLessThanOrEqual(5, count($payload['top']));
    }

    public function test_asn_ranks_high_because_collection_is_close(): void
    {
        $this->seed(PortfolioSeeder::class);
        $user = User::query()->where('email', 'robbi@controltower.test')->firstOrFail();
        $payload = app(TodayPriorityService::class)->build($user);
        $names = collect($payload['top'])->pluck('project_name');

        $this->assertTrue($names->contains('ASN Cemerlang'));
    }

    public function test_tda_does_not_displace_collect_or_protect(): void
    {
        $this->seed(PortfolioSeeder::class);
        $user = User::query()->where('email', 'robbi@controltower.test')->firstOrFail();
        $payload = app(TodayPriorityService::class)->build($user);
        $top = collect($payload['top']);

        $collectProtect = $top->whereIn('lane', ['COLLECT', 'PROTECT']);
        $tda = $top->firstWhere('project_name', 'TDA Platform & Technology');

        $this->assertNotEmpty($collectProtect);
        $this->assertNull($tda);
    }

    public function test_project_crud_and_primary_action(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/projects', [
            'name' => 'Project Baru',
            'category' => ProjectCategory::ClientProject->value,
            'stage' => ProjectStage::Committed->value,
            'priority_lane' => PriorityLane::Deliver->value,
            'primary_next_action' => 'Tulis scope',
        ])->assertRedirect();

        $project = Project::query()->where('name', 'Project Baru')->firstOrFail();
        $this->assertNotNull($project->primary_next_action_id);

        $this->actingAs($user)->get('/projects/'.$project->id)->assertOk();

        $this->actingAs($user)->patch('/projects/'.$project->id, [
            'description' => 'Updated',
        ])->assertRedirect();

        $this->assertSame('Updated', $project->fresh()->description);
    }

    public function test_projects_index_default_priority_sort(): void
    {
        $this->seed(PortfolioSeeder::class);
        $user = User::query()->where('email', 'robbi@controltower.test')->firstOrFail();

        $this->actingAs($user)
            ->get('/projects')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Projects/Index')
                ->has('projects.data', 14));

        $this->actingAs($user)
            ->get('/projects?sort=name&direction=asc')
            ->assertOk();
    }

    public function test_start_done_and_snooze_primary_action(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create([
            'owner_user_id' => $user->id,
            'category' => ProjectCategory::ClientRecurring,
            'stage' => ProjectStage::Recurring,
        ]);
        $action = ProjectAction::factory()->create([
            'project_id' => $project->id,
            'owner_user_id' => $user->id,
            'is_primary' => true,
        ]);
        $project->update(['primary_next_action_id' => $action->id]);

        $this->actingAs($user)->post('/actions/'.$action->id.'/start')->assertRedirect();
        $this->assertSame(ActionStatus::InProgress, $action->fresh()->status);

        $this->actingAs($user)->post('/actions/'.$action->id.'/snooze')->assertRedirect();
        $this->assertNotNull($action->fresh()->due_at);

        $this->actingAs($user)->post('/actions/'.$action->id.'/complete', [
            'next_state' => DoneNextState::DecideLater->value,
        ])->assertRedirect();

        $this->assertSame(ActionStatus::Done, $action->fresh()->status);
        $this->assertNull($project->fresh()->primary_next_action_id);
    }

    public function test_waiting_contact_and_resolve(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['owner_user_id' => $user->id]);

        $this->actingAs($user)->post('/waiting', [
            'project_id' => $project->id,
            'waiting_for_name' => 'Client A',
            'waiting_for_type' => 'CLIENT',
        ])->assertRedirect();

        $waiting = WaitingItem::query()->firstOrFail();

        $this->actingAs($user)->post('/waiting/'.$waiting->id.'/contacted')->assertRedirect();
        $this->assertSame(1, $waiting->fresh()->followup_count);

        $this->actingAs($user)->post('/waiting/'.$waiting->id.'/resolve')->assertRedirect();
        $this->assertSame('RESOLVED', $waiting->fresh()->status->value);
    }

    public function test_receivable_and_confirmed_payment(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['owner_user_id' => $user->id]);

        $this->actingAs($user)->post('/receivables', [
            'project_id' => $project->id,
            'description' => 'Invoice 1',
            'amount' => 2_000_000,
            'status' => ReceivableStatus::Issued->value,
        ])->assertRedirect();

        $receivable = Receivable::query()->firstOrFail();
        $this->assertSame(2_000_000, $receivable->amount);

        $this->actingAs($user)->post('/receivables/'.$receivable->id.'/payments', [
            'amount' => 2_000_000,
            'paid_at' => now()->toDateString(),
            'payment_method' => 'TRANSFER',
        ])->assertRedirect();

        $this->assertSame(ReceivableStatus::Paid, $receivable->fresh()->status);
        $this->assertDatabaseHas('payments', [
            'receivable_id' => $receivable->id,
            'amount' => 2_000_000,
            'confirmed_by' => $user->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'entity_type' => Payment::class,
            'action' => 'created',
        ]);
    }

    public function test_idea_is_parked_by_default_and_activation_requires_gate(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/ideas', [
            'title' => 'Ide baru',
            'problem' => 'Belum tervalidasi',
        ])->assertRedirect();

        $idea = Idea::query()->firstOrFail();
        $this->assertSame(IdeaStatus::Captured, $idea->status);

        $this->actingAs($user)->post('/ideas/'.$idea->id.'/activate')
            ->assertSessionHasErrors('activate');

        $this->actingAs($user)->patch('/ideas/'.$idea->id, [
            'status' => IdeaStatus::Parked->value,
            'requested_by_client' => true,
        ])->assertRedirect();

        $this->actingAs($user)->post('/ideas/'.$idea->id.'/activate', [
            'reason' => 'Client minta',
        ])->assertRedirect();

        $this->assertSame(IdeaStatus::Approved, $idea->fresh()->status);
        $this->assertDatabaseHas('projects', ['name' => 'Ide baru']);
        $this->assertSame(
            ProjectStage::Opportunity,
            Project::query()->where('name', 'Ide baru')->firstOrFail()->stage,
        );
    }

    public function test_unknown_money_stays_null_in_seed(): void
    {
        $this->seed(PortfolioSeeder::class);

        $asn = Receivable::query()
            ->whereHas('project', fn ($q) => $q->where('name', 'ASN Cemerlang'))
            ->firstOrFail();
        $baznas = Receivable::query()
            ->whereHas('project', fn ($q) => $q->where('name', 'Aplikasi BAZNAS'))
            ->firstOrFail();

        $this->assertNull($asn->amount);
        $this->assertNull($baznas->amount);
        $this->assertSame(410_000_000, (int) FinancialGoal::query()->sum('target_amount'));
    }
}
