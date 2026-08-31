<?php

namespace App\Services;

use App\Enums\PriorityLane;
use App\Enums\ProjectCategory;
use App\Enums\ProjectHealth;
use App\Enums\ProjectStage;
use App\Enums\WaitingStatus;
use App\Models\Project;
use App\Models\ProjectAction;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Collection;

class TodayPriorityService
{
    public function __construct(
        private readonly PriorityScoringService $scoring,
        private readonly ProjectHealthService $health,
        private readonly WaitingService $waiting,
        private readonly RevenueSummaryService $revenue,
    ) {}

    /**
     * @return array{
     *     kpis: array<string, mixed>,
     *     top: list<array<string, mixed>>,
     *     money_first: list<array<string, mixed>>,
     *     protect_mrr: list<array<string, mixed>>,
     *     waiting_too_long: list<array<string, mixed>>,
     *     needs_decision: list<array<string, mixed>>
     * }
     */
    public function build(User $user, ?int $limit = null): array
    {
        $limit = $limit ?? (int) config('controltower.today.max');
        $hardLimit = (int) config('controltower.today.hard_limit');
        $limit = min($limit, $hardLimit);

        $this->waiting->refreshOpenItems();

        $projects = Project::query()
            ->with([
                'primaryNextAction',
                'waitingItems',
                'contracts',
                'opportunities',
                'receivables',
                'client',
            ])
            ->where('owner_user_id', $user->id)
            ->where('is_archived', false)
            ->get();

        foreach ($projects as $project) {
            $this->health->refresh($project);

            if ($project->primaryNextAction) {
                $this->scoring->apply($project, $project->primaryNextAction);
                $project->setRelation('primaryNextAction', $project->primaryNextAction->fresh());
            }
        }

        $candidates = $projects
            ->filter(fn (Project $project): bool => $this->isAutomaticCandidate($project))
            ->map(function (Project $project): array {
                $action = $project->primaryNextAction;

                if (! $action instanceof ProjectAction) {
                    throw new \LogicException('Kandidat Today harus punya primary next action.');
                }

                return $this->card($project, $action);
            })
            ->sortByDesc(fn (array $card): int => $card['priority_score'])
            ->values();

        $top = $this->selectTop($candidates, $limit);

        $moneyFirst = array_values($candidates
            ->filter(fn (array $card): bool => in_array($card['lane'], [PriorityLane::Collect->value, PriorityLane::Close->value], true)
                || $card['cash_proximity'] >= 90)
            ->take(5)
            ->all());

        $protectMrr = array_values($candidates
            ->filter(fn (array $card): bool => $card['lane'] === PriorityLane::Protect->value)
            ->take(5)
            ->all());

        $needsDecision = array_values($projects
            ->filter(fn (Project $project): bool => ! $project->isParked()
                && $project->stage !== ProjectStage::Closed
                && $project->primary_next_action_id === null)
            ->map(fn (Project $project): array => $this->decisionCard($project))
            ->all());

        return [
            'kpis' => [
                ...$this->revenue->summarize($user),
                'waiting_due' => $this->waiting->followUpDueCount($user),
            ],
            'top' => $top,
            'money_first' => $moneyFirst,
            'protect_mrr' => $protectMrr,
            'waiting_too_long' => $this->waitingCards($projects),
            'needs_decision' => $needsDecision,
        ];
    }

    public function isAutomaticCandidate(Project $project): bool
    {
        if ($project->is_archived || $project->isParked() || $project->stage === ProjectStage::Closed) {
            return false;
        }

        return $project->primaryNextAction !== null;
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $candidates
     * @return list<array<string, mixed>>
     */
    public function selectTop(Collection $candidates, int $limit): array
    {
        $selected = [];
        $deepWork = 0;
        $maxDeepWork = (int) config('controltower.today.max_deep_work');

        $mustInclude = $candidates->filter(function (array $card): bool {
            return $card['overdue_collection'] || $card['critical_recurring'] || $card['pinned'];
        });

        foreach ($mustInclude as $card) {
            if (count($selected) >= $limit) {
                break;
            }

            if ($this->shouldSkipDeepWork($card, $deepWork, $maxDeepWork)) {
                continue;
            }

            $selected[] = $card;

            if ($card['is_deep_work']) {
                $deepWork++;
            }
        }

        $selectedIds = array_column($selected, 'action_id');

        foreach ($candidates as $card) {
            if (count($selected) >= $limit) {
                break;
            }

            if (in_array($card['action_id'], $selectedIds, true)) {
                continue;
            }

            if ($this->shouldSkipDeepWork($card, $deepWork, $maxDeepWork)) {
                continue;
            }

            if ($this->isOrdinaryLowLane($card) && $this->wouldDisplaceCollectProtect($card, $candidates, $selected)) {
                continue;
            }

            $selected[] = $card;
            $selectedIds[] = $card['action_id'];

            if ($card['is_deep_work']) {
                $deepWork++;
            }
        }

        return $selected;
    }

    /**
     * @return array<string, mixed>
     */
    public function card(Project $project, ProjectAction $action): array
    {
        $net = $project->trackedMonthlyNet();
        $potential = $project->potentialMrr();

        return [
            'project_id' => $project->id,
            'project_name' => $project->name,
            'project_slug' => $project->slug,
            'action_id' => $action->id,
            'lane' => $project->priority_lane->value,
            'lane_label' => $project->priority_lane->label(),
            'stage' => $project->stage->value,
            'health' => $project->health->value,
            'health_reason' => $project->health_reason,
            'title' => $action->title,
            'why_now' => $action->why_now ?? [],
            'revenue_context' => $this->revenueContext($net, $potential),
            'tracked_net_monthly' => $net,
            'potential_mrr' => $potential,
            'due_at' => $action->due_at?->toIso8601String(),
            'effort' => $action->effort_level->value,
            'effort_label' => $action->effort_level->label(),
            'priority_score' => $action->priority_score,
            'cash_proximity' => $action->cash_proximity,
            'is_deep_work' => $action->effort_level->isDeepWork(),
            'overdue_collection' => $project->priority_lane === PriorityLane::Collect
                && $action->isOverdue(),
            'critical_recurring' => $project->priority_lane === PriorityLane::Protect
                && $project->health !== ProjectHealth::Green,
            'pinned' => $project->priority_override !== null,
            'category' => $project->category->value,
        ];
    }

    /**
     * @param  Collection<int, Project>  $projects
     * @return list<array<string, mixed>>
     */
    private function waitingCards(Collection $projects): array
    {
        $cards = [];

        foreach ($projects as $project) {
            foreach ($project->waitingItems as $item) {
                if (! in_array($item->status, [WaitingStatus::FollowUpDue, WaitingStatus::Stale], true)
                    && ! $item->isFollowUpDue()
                    && ! $item->isStale()) {
                    continue;
                }

                $cards[] = [
                    'project_id' => $project->id,
                    'project_name' => $project->name,
                    'waiting_id' => $item->id,
                    'waiting_for' => $item->waiting_for_name,
                    'waiting_type' => $item->waiting_for_type->value,
                    'status' => $item->status->value,
                    'age_days' => $item->ageInDays(),
                    'next_followup_at' => $item->next_followup_at?->toIso8601String(),
                ];
            }
        }

        return $cards;
    }

    /**
     * @return array<string, mixed>
     */
    private function decisionCard(Project $project): array
    {
        return [
            'project_id' => $project->id,
            'project_name' => $project->name,
            'lane' => $project->priority_lane->value,
            'stage' => $project->stage->value,
            'health' => $project->health->value,
            'health_reason' => $project->health_reason,
        ];
    }

    private function revenueContext(?int $net, ?int $potential): ?string
    {
        if ($net !== null) {
            return 'MRR '.Money::format($net);
        }

        if ($potential !== null) {
            return 'Potential '.Money::format($potential);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $card
     */
    private function shouldSkipDeepWork(array $card, int $deepWork, int $maxDeepWork): bool
    {
        return $card['is_deep_work'] && $deepWork >= $maxDeepWork;
    }

    /**
     * @param  array<string, mixed>  $card
     */
    private function isOrdinaryLowLane(array $card): bool
    {
        $lane = PriorityLane::from($card['lane']);
        $category = ProjectCategory::from($card['category']);

        if ($card['pinned'] || $card['critical_recurring'] || $card['overdue_collection']) {
            return false;
        }

        return in_array($lane, [PriorityLane::Experiment, PriorityLane::Management, PriorityLane::Park], true)
            || $category === ProjectCategory::CommunityResponsibility
            || $category === ProjectCategory::ProductExperiment;
    }

    /**
     * Experiment / community / ordinary management must not displace COLLECT/PROTECT.
     *
     * @param  array<string, mixed>  $card
     * @param  Collection<int, array<string, mixed>>  $candidates
     * @param  list<array<string, mixed>>  $selected
     */
    private function wouldDisplaceCollectProtect(array $card, Collection $candidates, array $selected): bool
    {
        $selectedIds = array_column($selected, 'action_id');

        return $candidates->contains(function (array $other) use ($selectedIds): bool {
            if (in_array($other['action_id'], $selectedIds, true)) {
                return false;
            }

            return in_array($other['lane'], [PriorityLane::Collect->value, PriorityLane::Protect->value], true);
        });
    }
}
