<?php

namespace App\Services;

use App\Enums\ActionType;
use App\Enums\EffortLevel;
use App\Enums\PriorityLane;
use App\Enums\ProjectCategory;
use App\Enums\ProjectHealth;
use App\Enums\ProjectStage;
use App\Enums\ReceivableStatus;
use App\Enums\WaitingStatus;
use App\Models\Project;
use App\Models\ProjectAction;
use App\Models\Receivable;
use App\Models\WaitingItem;
use App\Support\Money;
use Carbon\CarbonInterface;

class PriorityScoringService
{
    /**
     * @return array{
     *     cash_proximity: int,
     *     revenue_impact: int,
     *     recurring_protection: int,
     *     urgency: int,
     *     waiting_age: int,
     *     strategic_importance: int,
     *     effort_penalty: int,
     *     blocker_boost: int,
     *     manual_boost: int,
     *     priority_score: int,
     *     why_now: list<string>
     * }
     */
    public function score(Project $project, ProjectAction $action): array
    {
        $cashProximity = $this->cashProximity($project, $action);
        $revenueImpact = $this->revenueImpact($project);
        $recurringProtection = $this->recurringProtection($project, $action);
        $urgency = $this->urgency($action->due_at);
        $waitingAge = $this->waitingAge($project);
        $strategicImportance = $this->clamp($project->strategic_importance);
        $effortPenalty = $action->effort_level->penalty();
        $blockerBoost = $this->blockerBoost($project);
        $manualBoost = $this->clamp($project->priority_override ?? 0);

        $base = (0.25 * $cashProximity)
            + (0.20 * $revenueImpact)
            + (0.20 * $recurringProtection)
            + (0.15 * $urgency)
            + (0.10 * $waitingAge)
            + (0.10 * $strategicImportance);

        $priorityScore = $this->clamp(
            (int) round($base - $effortPenalty + $blockerBoost + $manualBoost),
        );

        $whyNow = $this->whyNow(
            $project,
            $action,
            $cashProximity,
            $revenueImpact,
            $recurringProtection,
            $urgency,
            $waitingAge,
            $effortPenalty,
        );

        return [
            'cash_proximity' => $cashProximity,
            'revenue_impact' => $revenueImpact,
            'recurring_protection' => $recurringProtection,
            'urgency' => $urgency,
            'waiting_age' => $waitingAge,
            'strategic_importance' => $strategicImportance,
            'effort_penalty' => $effortPenalty,
            'blocker_boost' => $blockerBoost,
            'manual_boost' => $manualBoost,
            'priority_score' => $priorityScore,
            'why_now' => $whyNow,
        ];
    }

    public function apply(Project $project, ProjectAction $action): ProjectAction
    {
        $score = $this->score($project, $action);

        $action->fill([
            'cash_proximity' => $score['cash_proximity'],
            'revenue_impact' => $score['revenue_impact'],
            'recurring_protection' => $score['recurring_protection'],
            'urgency' => $score['urgency'],
            'waiting_age' => $score['waiting_age'],
            'strategic_importance' => $score['strategic_importance'],
            'priority_score' => $score['priority_score'],
            'why_now' => $score['why_now'],
        ]);
        $action->save();

        return $action;
    }

    public function cashProximity(Project $project, ProjectAction $action): int
    {
        if ($project->priority_lane === PriorityLane::Park || $project->stage === ProjectStage::Parked) {
            return 0;
        }

        if ($project->category === ProjectCategory::ProductExperiment
            || $project->priority_lane === PriorityLane::Experiment) {
            return 10;
        }

        if ($project->category === ProjectCategory::CommunityResponsibility) {
            return 25;
        }

        if ($project->stage === ProjectStage::Collection
            || $action->type === ActionType::Collect
            || $this->hasOpenReceivable($project)) {
            return 100;
        }

        if ($project->priority_lane === PriorityLane::Collect
            && in_array($project->stage, [
                ProjectStage::Delivery,
                ProjectStage::InternalReview,
                ProjectStage::ClientReview,
            ], true)) {
            return 95;
        }

        if ($project->priority_lane === PriorityLane::Close && $project->potentialMrr() !== null) {
            return 90;
        }

        if ($project->priority_lane === PriorityLane::Protect
            && $project->stage === ProjectStage::Recurring) {
            return 85;
        }

        if ($project->priority_lane === PriorityLane::Close) {
            return 70;
        }

        if (in_array($project->priority_lane, [PriorityLane::Management], true)
            || $project->category === ProjectCategory::InternalResponsibility) {
            return 35;
        }

        if ($project->priority_lane === PriorityLane::Deliver) {
            return 55;
        }

        return 55;
    }

    public function revenueImpact(Project $project): int
    {
        $amount = max(
            $project->trackedMonthlyNet() ?? 0,
            $project->potentialMrr() ?? 0,
            $this->openReceivableAmount($project) ?? 0,
        );

        if ($amount <= 0) {
            return 0;
        }

        return $this->clamp((int) round(($amount / 6_000_000) * 100));
    }

    public function recurringProtection(Project $project, ProjectAction $action): int
    {
        $isRecurring = $project->stage === ProjectStage::Recurring
            || $project->priority_lane === PriorityLane::Protect
            || $project->category === ProjectCategory::ClientRecurring;

        if ($isRecurring && ($project->health === ProjectHealth::Red || $action->type === ActionType::Fix)) {
            return 100;
        }

        if ($isRecurring && $project->health === ProjectHealth::Yellow) {
            return 80;
        }

        if ($isRecurring) {
            return 60;
        }

        if ($project->potentialMrr() !== null) {
            return 30;
        }

        return 0;
    }

    public function urgency(?CarbonInterface $dueAt): int
    {
        if ($dueAt === null) {
            return 30;
        }

        if ($dueAt->lt(now())) {
            return 100;
        }

        if ($dueAt->isToday()) {
            return 95;
        }

        $days = (int) now()->startOfDay()->diffInDays($dueAt->copy()->startOfDay(), false);

        if ($days <= 2) {
            return 85;
        }

        if ($days <= 7) {
            return 65;
        }

        return 30;
    }

    public function waitingAge(Project $project): int
    {
        $open = $project->waitingItems
            ->first(fn (WaitingItem $item): bool => $item->status !== WaitingStatus::Resolved);

        if ($open === null) {
            return 0;
        }

        return $this->clamp($open->ageInDays() * 10);
    }

    public function effortPenalty(EffortLevel $effort): int
    {
        return $effort->penalty();
    }

    public function isOverdue(?CarbonInterface $dueAt): bool
    {
        return $dueAt !== null && $dueAt->lt(now());
    }

    /**
     * @param  list<string>  $extra
     * @return list<string>
     */
    public function whyNow(
        Project $project,
        ProjectAction $action,
        int $cashProximity,
        int $revenueImpact,
        int $recurringProtection,
        int $urgency,
        int $waitingAge,
        int $effortPenalty,
        array $extra = [],
    ): array {
        $reasons = $extra;

        if ($urgency >= 100) {
            $reasons[] = 'overdue';
        } elseif ($urgency >= 95) {
            $reasons[] = 'jatuh tempo hari ini';
        } elseif ($urgency >= 85) {
            $reasons[] = 'jatuh tempo dalam 2 hari';
        }

        if ($cashProximity >= 100) {
            $reasons[] = 'dekat dengan pembayaran';
        } elseif ($cashProximity >= 95) {
            $reasons[] = 'penyelesaian membuka pembayaran';
        } elseif ($cashProximity >= 90) {
            $reasons[] = 'peluang recurring yang siap di-close';
        }

        $net = $project->trackedMonthlyNet();
        if ($recurringProtection >= 80 && $net !== null) {
            $reasons[] = 'melindungi '.Money::formatOrDash($net);
        } elseif ($recurringProtection >= 80) {
            $reasons[] = 'melindungi recurring revenue';
        } elseif ($recurringProtection >= 60) {
            $reasons[] = 'menjaga recurring yang sedang berjalan';
        }

        $openWaiting = $project->waitingItems
            ->first(fn (WaitingItem $item): bool => $item->status !== WaitingStatus::Resolved);

        if ($openWaiting !== null && $waitingAge >= 30) {
            $days = $openWaiting->ageInDays();
            $reasons[] = 'sudah menunggu '.$openWaiting->waiting_for_type->label().' '.$days.' hari';
        }

        if ($effortPenalty === 0) {
            $reasons[] = 'effort rendah';
        }

        if ($project->priority_override) {
            $reasons[] = $project->priority_override_reason ?: 'dipin owner';
        }

        if ($revenueImpact >= 50 && $net === null && $project->potentialMrr() !== null) {
            $reasons[] = 'potential MRR '.Money::formatOrDash($project->potentialMrr());
        }

        return array_values(array_unique($reasons));
    }

    private function blockerBoost(Project $project): int
    {
        $boost = 0;

        if ($project->health === ProjectHealth::Red) {
            $boost += 15;
        }

        $openWaiting = $project->waitingItems
            ->first(fn (WaitingItem $item): bool => $item->status !== WaitingStatus::Resolved);

        if ($openWaiting?->isFollowUpDue()) {
            $boost += 8;
        }

        if ($openWaiting?->isStale()) {
            $boost += 10;
        }

        return $boost;
    }

    private function hasOpenReceivable(Project $project): bool
    {
        return $project->receivables->contains(
            fn (Receivable $receivable): bool => in_array($receivable->status, [
                ReceivableStatus::Expected,
                ReceivableStatus::Issued,
                ReceivableStatus::Partial,
                ReceivableStatus::Overdue,
            ], true),
        );
    }

    private function openReceivableAmount(Project $project): ?int
    {
        $amount = $project->receivables
            ->filter(fn (Receivable $receivable): bool => $receivable->isOpen())
            ->sum(fn (Receivable $receivable): int => $receivable->amount ?? 0);

        return $amount > 0 ? (int) $amount : null;
    }

    private function clamp(int $value): int
    {
        return max(0, min(100, $value));
    }
}
