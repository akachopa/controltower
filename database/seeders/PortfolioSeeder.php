<?php

namespace Database\Seeders;

use App\Enums\ActionStatus;
use App\Enums\ActionType;
use App\Enums\ActivitySource;
use App\Enums\BillingCycle;
use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Enums\EffortLevel;
use App\Enums\IdeaStatus;
use App\Enums\OpportunityStage;
use App\Enums\OpportunityType;
use App\Enums\PriorityLane;
use App\Enums\ProjectCategory;
use App\Enums\ProjectStage;
use App\Enums\ReceivableStatus;
use App\Enums\WaitingStatus;
use App\Enums\WaitingType;
use App\Models\Client;
use App\Models\Contract;
use App\Models\FinancialGoal;
use App\Models\Idea;
use App\Models\Project;
use App\Models\ProjectAction;
use App\Models\Receivable;
use App\Models\RevenueOpportunity;
use App\Models\User;
use App\Models\WaitingItem;
use App\Services\PriorityScoringService;
use App\Services\ProjectHealthService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PortfolioSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->updateOrCreate(
            ['email' => 'robbi@controltower.test'],
            [
                'name' => 'Robbi',
                'password' => Hash::make('password'),
                'timezone' => 'Asia/Jakarta',
                'email_verified_at' => now(),
            ],
        );

        $clients = [
            'baznas' => $this->client('BAZNAS'),
            'mbg' => $this->client('MBG'),
            'smb' => $this->client('SMB Thegaun / Mahagaun', 'Thegaun'),
            'arconesia' => $this->client('Arconesia'),
            'taxi' => $this->client('Taxi Abang'),
            'nakhoda' => $this->client('Nakhoda Nusantara'),
            'asn' => $this->client('ASN Cemerlang'),
        ];

        $baznas = $this->project($user, [
            'name' => 'Aplikasi BAZNAS',
            'category' => ProjectCategory::ClientProject,
            'stage' => ProjectStage::Delivery,
            'priority_lane' => PriorityLane::Collect,
            'strategic_importance' => 70,
            'client_id' => $clients['baznas']->id,
            'description' => 'Aplikasi belum selesai dan masih ada potensi pembayaran.',
            'metadata' => ['monetization' => 'ONE_OFF'],
            'action' => [
                'title' => 'Tentukan remaining scope yang harus selesai agar pembayaran bisa dicairkan.',
                'type' => ActionType::Deliver,
                'effort' => EffortLevel::OneDay,
                'due_at' => now()->addDays(5),
            ],
        ]);
        Receivable::query()->updateOrCreate(
            [
                'project_id' => $baznas->id,
                'description' => 'Potensi pembayaran sisa pengerjaan',
            ],
            [
                'client_id' => $clients['baznas']->id,
                'amount' => null,
                'status' => ReceivableStatus::Expected,
            ],
        );

        $mbg = $this->project($user, [
            'name' => 'Aplikasi MBG',
            'category' => ProjectCategory::ClientRecurring,
            'stage' => ProjectStage::Recurring,
            'priority_lane' => PriorityLane::Protect,
            'strategic_importance' => 85,
            'client_id' => $clients['mbg']->id,
            'action' => [
                'title' => 'Selesaikan revisi kritis yang memengaruhi operasional client.',
                'type' => ActionType::Fix,
                'effort' => EffortLevel::HalfDay,
                'due_at' => now()->subDay(),
            ],
        ]);
        $this->contract($mbg, $clients['mbg']->id, 6_000_000, 3_000_000);

        $smb = $this->project($user, [
            'name' => 'SMB Thegaun / Mahagaun',
            'category' => ProjectCategory::ClientRecurring,
            'stage' => ProjectStage::Recurring,
            'priority_lane' => PriorityLane::Protect,
            'strategic_importance' => 80,
            'client_id' => $clients['smb']->id,
            'action' => [
                'title' => 'Tentukan prioritas support dan aktivitas marketing paling penting minggu ini.',
                'type' => ActionType::Decide,
                'effort' => EffortLevel::OneHour,
                'due_at' => now()->addDays(3),
            ],
        ]);
        $this->contract($smb, $clients['smb']->id, null, 5_000_000);

        $this->project($user, [
            'name' => 'ASCON IT, Innovation & Team Lead',
            'category' => ProjectCategory::InternalResponsibility,
            'stage' => ProjectStage::Committed,
            'priority_lane' => PriorityLane::Management,
            'strategic_importance' => 50,
            'action' => [
                'title' => 'Review blocker IT, inovasi, dan pekerjaan tim.',
                'type' => ActionType::Review,
                'effort' => EffortLevel::OneHour,
                'due_at' => now()->addDays(2),
            ],
        ]);

        $accounting = $this->project($user, [
            'name' => 'Accounting & Tax Operations',
            'category' => ProjectCategory::ClientRecurring,
            'stage' => ProjectStage::Recurring,
            'priority_lane' => PriorityLane::Protect,
            'strategic_importance' => 82,
            'action' => [
                'title' => 'Monitor delivery tim dan petakan pekerjaan repetitif untuk otomatisasi.',
                'type' => ActionType::Review,
                'effort' => EffortLevel::OneHour,
                'due_at' => now()->addDays(4),
            ],
        ]);
        $this->contract($accounting, null, null, 6_000_000);

        $arconesia = $this->project($user, [
            'name' => 'Arconesia Operational Support',
            'category' => ProjectCategory::Opportunity,
            'stage' => ProjectStage::Opportunity,
            'priority_lane' => PriorityLane::Close,
            'strategic_importance' => 65,
            'client_id' => $clients['arconesia']->id,
            'action' => [
                'title' => 'Definisikan scope operational & digital support dan closing retainer Rp3 juta/bulan.',
                'type' => ActionType::FollowUp,
                'effort' => EffortLevel::OneHour,
                'due_at' => now()->addDays(2),
            ],
        ]);
        $this->opportunity($arconesia, OpportunityType::Retainer, 3_000_000, 50);

        $taxi = $this->project($user, [
            'name' => 'Taxi Abang',
            'category' => ProjectCategory::ClientProject,
            'stage' => ProjectStage::ClientReview,
            'priority_lane' => PriorityLane::Close,
            'strategic_importance' => 68,
            'client_id' => $clients['taxi']->id,
            'action' => [
                'title' => 'Dapatkan review client, selesaikan revisi final, lalu kunci acceptance dan subscription.',
                'type' => ActionType::FollowUp,
                'effort' => EffortLevel::FifteenMin,
                'due_at' => now(),
            ],
        ]);
        $this->opportunity($taxi, OpportunityType::Subscription, 2_000_000, 60);
        $this->waiting($taxi, 'Review client Taxi Abang', WaitingType::Review, now()->subDays(5), now()->subDay());

        $nakhoda = $this->project($user, [
            'name' => 'Nakhoda Nusantara',
            'category' => ProjectCategory::ClientProject,
            'stage' => ProjectStage::ClientReview,
            'priority_lane' => PriorityLane::Close,
            'strategic_importance' => 55,
            'client_id' => $clients['nakhoda']->id,
            'action' => [
                'title' => 'Follow-up review dan tawarkan development/maintenance lanjutan.',
                'type' => ActionType::FollowUp,
                'effort' => EffortLevel::FifteenMin,
                'due_at' => now()->addDays(3),
            ],
        ]);
        RevenueOpportunity::query()->updateOrCreate(
            [
                'project_id' => $nakhoda->id,
                'type' => OpportunityType::Project,
            ],
            [
                'potential_one_off' => null,
                'potential_mrr' => null,
                'probability' => 40,
                'stage' => OpportunityStage::Proposal,
                'notes' => 'Potential MRR tidak diasumsikan.',
            ],
        );
        $this->waiting($nakhoda, 'Review client Nakhoda', WaitingType::Client, now()->subDays(4), now()->addDay());

        $asn = $this->project($user, [
            'name' => 'ASN Cemerlang',
            'category' => ProjectCategory::ClientProject,
            'stage' => ProjectStage::Collection,
            'priority_lane' => PriorityLane::Collect,
            'strategic_importance' => 75,
            'client_id' => $clients['asn']->id,
            'action' => [
                'title' => 'Final delivery lalu collect payment.',
                'type' => ActionType::Collect,
                'effort' => EffortLevel::OneHour,
                'due_at' => now()->subDay(),
            ],
        ]);
        Receivable::query()->updateOrCreate(
            [
                'project_id' => $asn->id,
                'description' => 'Expected payment final delivery',
            ],
            [
                'client_id' => $clients['asn']->id,
                'amount' => null,
                'status' => ReceivableStatus::Expected,
                'next_followup_at' => now(),
            ],
        );
        $this->waiting($asn, 'Payment ASN Cemerlang', WaitingType::Payment, now()->subDays(2), now());

        $this->project($user, [
            'name' => 'Japan Simplefun',
            'category' => ProjectCategory::ProductExperiment,
            'stage' => ProjectStage::Parked,
            'priority_lane' => PriorityLane::Park,
            'strategic_importance' => 20,
            'action' => [
                'title' => 'Validasi willingness-to-pay sebelum development tambahan.',
                'type' => ActionType::Decide,
                'effort' => EffortLevel::Unknown,
            ],
        ]);

        $this->project($user, [
            'name' => 'TemplateBisnis.com',
            'category' => ProjectCategory::ProductExperiment,
            'stage' => ProjectStage::Parked,
            'priority_lane' => PriorityLane::Park,
            'strategic_importance' => 20,
            'action' => [
                'title' => 'Validasi market dan revenue sebelum development tambahan.',
                'type' => ActionType::Decide,
                'effort' => EffortLevel::Unknown,
            ],
        ]);

        $this->project($user, [
            'name' => 'Webzi.id',
            'category' => ProjectCategory::ProductExperiment,
            'stage' => ProjectStage::Parked,
            'priority_lane' => PriorityLane::Park,
            'strategic_importance' => 20,
            'action' => [
                'title' => 'Validasi market dan revenue sebelum development tambahan.',
                'type' => ActionType::Decide,
                'effort' => EffortLevel::Unknown,
            ],
        ]);

        $this->project($user, [
            'name' => 'TDA Platform & Technology',
            'category' => ProjectCategory::CommunityResponsibility,
            'stage' => ProjectStage::Committed,
            'priority_lane' => PriorityLane::Management,
            'strategic_importance' => 35,
            'description' => 'Kerjakan hanya deadline, incident, atau blocker yang benar-benar membutuhkan keputusan owner.',
            'metadata' => [
                'monetization' => 'NON_BUSINESS',
                'subprojects' => ['TDAPassport', 'TDAOne'],
            ],
            'action' => [
                'title' => 'Kerjakan hanya deadline, incident, atau blocker yang benar-benar membutuhkan keputusan owner.',
                'type' => ActionType::Review,
                'effort' => EffortLevel::MultiDay,
            ],
        ]);

        $this->project($user, [
            'name' => 'New Client Acquisition Team',
            'category' => ProjectCategory::Team,
            'stage' => ProjectStage::Committed,
            'priority_lane' => PriorityLane::Close,
            'strategic_importance' => 55,
            'action' => [
                'title' => 'Review pipeline qualified lead → meeting → proposal → closing.',
                'type' => ActionType::Review,
                'effort' => EffortLevel::OneHour,
                'due_at' => now()->addDays(2),
            ],
        ]);

        FinancialGoal::query()->updateOrCreate(
            ['user_id' => $user->id, 'name' => 'Umrah'],
            ['target_amount' => 50_000_000, 'current_amount' => null, 'target_date' => null, 'visibility' => 'private'],
        );
        FinancialGoal::query()->updateOrCreate(
            ['user_id' => $user->id, 'name' => 'Rumah'],
            ['target_amount' => 360_000_000, 'current_amount' => null, 'target_date' => null, 'visibility' => 'private'],
        );

        Idea::query()->updateOrCreate(
            ['user_id' => $user->id, 'title' => 'Japan Simplefun expansion'],
            [
                'problem' => 'Belum ada bukti willingness-to-pay.',
                'status' => IdeaStatus::Parked,
                'paying_customer_exists' => false,
            ],
        );

        $scoring = app(PriorityScoringService::class);
        $health = app(ProjectHealthService::class);

        Project::query()->with([
            'primaryNextAction',
            'waitingItems',
            'contracts',
            'opportunities',
            'receivables',
        ])->get()->each(function (Project $project) use ($scoring, $health): void {
            if ($project->primaryNextAction) {
                $scoring->apply($project, $project->primaryNextAction);
            }
            $health->refresh($project);
        });
    }

    private function client(string $name, ?string $company = null): Client
    {
        return Client::query()->updateOrCreate(
            ['name' => $name],
            ['company_name' => $company ?? $name],
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function project(User $user, array $data): Project
    {
        $actionData = $data['action'];
        unset($data['action']);

        $project = Project::query()->updateOrCreate(
            ['name' => $data['name'], 'owner_user_id' => $user->id],
            [
                ...$data,
                'owner_user_id' => $user->id,
                'last_activity_at' => now()->subDays(1),
                'stage_changed_at' => now()->subDays(7),
                'is_private' => true,
                'is_archived' => false,
            ],
        );

        $action = ProjectAction::query()->updateOrCreate(
            ['project_id' => $project->id, 'title' => $actionData['title']],
            [
                'type' => $actionData['type'],
                'status' => ActionStatus::Open,
                'owner_user_id' => $user->id,
                'due_at' => $actionData['due_at'] ?? null,
                'effort_level' => $actionData['effort'],
                'is_primary' => true,
                'source' => ActivitySource::Manual,
            ],
        );

        $project->forceFill(['primary_next_action_id' => $action->id])->save();

        return $project->fresh([
            'primaryNextAction',
            'waitingItems',
            'contracts',
            'opportunities',
            'receivables',
            'client',
        ]);
    }

    private function contract(Project $project, ?string $clientId, ?int $gross, int $net): Contract
    {
        return Contract::query()->updateOrCreate(
            ['project_id' => $project->id, 'contract_type' => ContractType::RecurringMonthly],
            [
                'client_id' => $clientId,
                'gross_amount' => $gross,
                'tracked_net_amount' => $net,
                'billing_cycle' => BillingCycle::Monthly,
                'status' => ContractStatus::Active,
                'starts_at' => now()->subMonths(6),
            ],
        );
    }

    private function opportunity(Project $project, OpportunityType $type, int $mrr, int $probability): RevenueOpportunity
    {
        return RevenueOpportunity::query()->updateOrCreate(
            ['project_id' => $project->id, 'type' => $type],
            [
                'potential_mrr' => $mrr,
                'probability' => $probability,
                'stage' => OpportunityStage::Negotiation,
            ],
        );
    }

    private function waiting(
        Project $project,
        string $name,
        WaitingType $type,
        \DateTimeInterface $since,
        \DateTimeInterface $followUp,
    ): WaitingItem {
        return WaitingItem::query()->updateOrCreate(
            ['project_id' => $project->id, 'waiting_for_name' => $name],
            [
                'waiting_for_type' => $type,
                'waiting_since' => $since,
                'next_followup_at' => $followUp,
                'stale_after_days' => 5,
                'status' => WaitingStatus::Open,
                'followup_count' => 1,
            ],
        );
    }
}
