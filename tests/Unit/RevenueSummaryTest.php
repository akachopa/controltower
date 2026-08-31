<?php

namespace Tests\Unit;

use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Enums\OpportunityStage;
use App\Enums\OpportunityType;
use App\Models\Contract;
use App\Models\Project;
use App\Models\RevenueOpportunity;
use App\Models\User;
use App\Services\RevenueSummaryService;
use Database\Seeders\PortfolioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevenueSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_active_mrr_is_14_million(): void
    {
        $this->seed(PortfolioSeeder::class);

        $this->assertSame(14_000_000, app(RevenueSummaryService::class)->activeMrr());
    }

    public function test_seed_potential_mrr_is_5_million(): void
    {
        $this->seed(PortfolioSeeder::class);

        $this->assertSame(5_000_000, app(RevenueSummaryService::class)->potentialMrr());
    }

    public function test_nakhoda_potential_stays_null(): void
    {
        $this->seed(PortfolioSeeder::class);

        $nakhoda = Project::query()->where('name', 'Nakhoda Nusantara')->firstOrFail();
        $opportunity = $nakhoda->opportunities()->firstOrFail();

        $this->assertNull($opportunity->potential_mrr);
    }

    public function test_active_mrr_sums_tracked_net_only(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['owner_user_id' => $user->id]);
        Contract::factory()->create([
            'project_id' => $project->id,
            'tracked_net_amount' => 3_000_000,
            'status' => ContractStatus::Active,
            'contract_type' => ContractType::RecurringMonthly,
        ]);
        Contract::factory()->create([
            'project_id' => $project->id,
            'tracked_net_amount' => 9_000_000,
            'status' => ContractStatus::Ended,
            'contract_type' => ContractType::RecurringMonthly,
        ]);

        $this->assertSame(3_000_000, app(RevenueSummaryService::class)->activeMrr());
    }

    public function test_lost_opportunity_is_excluded(): void
    {
        $project = Project::factory()->create();
        RevenueOpportunity::factory()->create([
            'project_id' => $project->id,
            'type' => OpportunityType::Retainer,
            'potential_mrr' => 3_000_000,
            'stage' => OpportunityStage::Lost,
        ]);

        $this->assertSame(0, app(RevenueSummaryService::class)->potentialMrr());
    }
}
