<?php

namespace App\Support;

use App\Enums\ReceivableStatus;
use App\Models\Contract;
use App\Models\FinancialGoal;
use App\Models\Idea;
use App\Models\Project;
use App\Models\ProjectAction;
use App\Models\ProjectActivity;
use App\Models\Receivable;
use App\Models\RevenueOpportunity;
use App\Models\WaitingItem;

final class Payloads
{
    /**
     * @return array<string, mixed>
     */
    public static function project(Project $project): array
    {
        $net = $project->relationLoaded('contracts') ? $project->trackedMonthlyNet() : null;
        $potential = $project->relationLoaded('opportunities') ? $project->potentialMrr() : null;
        $openWaiting = $project->relationLoaded('waitingItems')
            ? $project->waitingItems->first(fn (WaitingItem $item): bool => $item->status->isOpen())
            : null;

        return [
            'id' => $project->id,
            'name' => $project->name,
            'slug' => $project->slug,
            'description' => $project->description,
            'category' => $project->category->value,
            'category_label' => $project->category->label(),
            'stage' => $project->stage->value,
            'stage_label' => $project->stage->label(),
            'lane' => $project->priority_lane->value,
            'lane_label' => $project->priority_lane->label(),
            'health' => $project->health->value,
            'health_reason' => $project->health_reason,
            'strategic_importance' => $project->strategic_importance,
            'priority_override' => $project->priority_override,
            'priority_override_reason' => $project->priority_override_reason,
            'client' => $project->client ? [
                'id' => $project->client->id,
                'name' => $project->client->name,
            ] : null,
            'primary_next_action' => $project->primaryNextAction
                ? self::action($project->primaryNextAction)
                : null,
            'tracked_net_monthly' => $net,
            'tracked_net_monthly_formatted' => Money::format($net),
            'potential_mrr' => $potential,
            'potential_mrr_formatted' => Money::format($potential),
            'waiting' => $openWaiting ? self::waiting($openWaiting) : null,
            'last_activity_at' => $project->last_activity_at?->toIso8601String(),
            'target_date' => $project->target_date?->toIso8601String(),
            'priority_score' => $project->primaryNextAction?->priority_score,
            'is_archived' => $project->is_archived,
            'metadata' => $project->metadata,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function action(ProjectAction $action): array
    {
        return [
            'id' => $action->id,
            'project_id' => $action->project_id,
            'title' => $action->title,
            'type' => $action->type->value,
            'status' => $action->status->value,
            'due_at' => $action->due_at?->toIso8601String(),
            'started_at' => $action->started_at?->toIso8601String(),
            'completed_at' => $action->completed_at?->toIso8601String(),
            'effort_level' => $action->effort_level->value,
            'effort_label' => $action->effort_level->label(),
            'priority_score' => $action->priority_score,
            'cash_proximity' => $action->cash_proximity,
            'is_primary' => $action->is_primary,
            'why_now' => $action->why_now ?? [],
            'is_overdue' => $action->isOverdue(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function waiting(WaitingItem $item): array
    {
        return [
            'id' => $item->id,
            'project_id' => $item->project_id,
            'project_name' => $item->relationLoaded('project') ? $item->project?->name : null,
            'waiting_for_type' => $item->waiting_for_type->value,
            'waiting_for_type_label' => $item->waiting_for_type->label(),
            'waiting_for_name' => $item->waiting_for_name,
            'waiting_since' => $item->waiting_since->toIso8601String(),
            'last_contact_at' => $item->last_contact_at?->toIso8601String(),
            'next_followup_at' => $item->next_followup_at?->toIso8601String(),
            'expected_response_at' => $item->expected_response_at?->toIso8601String(),
            'followup_count' => $item->followup_count,
            'stale_after_days' => $item->stale_after_days,
            'status' => $item->status->value,
            'status_label' => $item->status->label(),
            'age_days' => $item->ageInDays(),
            'is_follow_up_due' => $item->isFollowUpDue(),
            'is_stale' => $item->isStale(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function contract(Contract $contract): array
    {
        return [
            'id' => $contract->id,
            'project_id' => $contract->project_id,
            'project_name' => $contract->relationLoaded('project') ? $contract->project?->name : null,
            'contract_type' => $contract->contract_type->value,
            'gross_amount' => $contract->gross_amount,
            'gross_amount_formatted' => Money::format($contract->gross_amount),
            'tracked_net_amount' => $contract->tracked_net_amount,
            'tracked_net_amount_formatted' => Money::format($contract->tracked_net_amount),
            'billing_cycle' => $contract->billing_cycle?->value,
            'status' => $contract->status->value,
            'starts_at' => $contract->starts_at?->toIso8601String(),
            'next_billing_at' => $contract->next_billing_at?->toIso8601String(),
            'notes' => $contract->notes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function opportunity(RevenueOpportunity $opportunity): array
    {
        return [
            'id' => $opportunity->id,
            'project_id' => $opportunity->project_id,
            'project_name' => $opportunity->relationLoaded('project') ? $opportunity->project?->name : null,
            'type' => $opportunity->type->value,
            'potential_one_off' => $opportunity->potential_one_off,
            'potential_one_off_formatted' => Money::format($opportunity->potential_one_off),
            'potential_mrr' => $opportunity->potential_mrr,
            'potential_mrr_formatted' => Money::format($opportunity->potential_mrr),
            'probability' => $opportunity->probability,
            'weighted_potential_mrr' => $opportunity->weightedPotentialMrr(),
            'weighted_potential_mrr_formatted' => Money::format($opportunity->weightedPotentialMrr()),
            'stage' => $opportunity->stage->value,
            'expected_decision_at' => $opportunity->expected_decision_at?->toIso8601String(),
            'notes' => $opportunity->notes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function receivable(Receivable $receivable): array
    {
        return [
            'id' => $receivable->id,
            'project_id' => $receivable->project_id,
            'project_name' => $receivable->relationLoaded('project') ? $receivable->project?->name : null,
            'client_name' => $receivable->relationLoaded('client') ? $receivable->client?->name : null,
            'description' => $receivable->description,
            'amount' => $receivable->amount,
            'amount_formatted' => Money::format($receivable->amount),
            'issued_at' => $receivable->issued_at?->toIso8601String(),
            'due_at' => $receivable->due_at?->toIso8601String(),
            'status' => $receivable->status->value,
            'status_label' => $receivable->status->label(),
            'paid_amount' => $receivable->paid_amount,
            'paid_amount_formatted' => Money::format($receivable->paid_amount),
            'remaining' => $receivable->remainingAmount(),
            'remaining_formatted' => Money::format($receivable->remainingAmount()),
            'paid_at' => $receivable->paid_at?->toIso8601String(),
            'is_open' => $receivable->status !== ReceivableStatus::Paid
                && $receivable->status !== ReceivableStatus::Cancelled,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function goal(FinancialGoal $goal): array
    {
        return [
            'id' => $goal->id,
            'name' => $goal->name,
            'target_amount' => $goal->target_amount,
            'target_amount_formatted' => Money::format($goal->target_amount),
            'current_amount' => $goal->current_amount,
            'current_amount_formatted' => Money::format($goal->current_amount),
            'remaining' => $goal->remainingAmount(),
            'remaining_formatted' => Money::format($goal->remainingAmount()),
            'progress' => $goal->progressPercent(),
            'target_date' => $goal->target_date?->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function idea(Idea $idea): array
    {
        return [
            'id' => $idea->id,
            'title' => $idea->title,
            'problem' => $idea->problem,
            'target_user' => $idea->target_user,
            'evidence' => $idea->evidence,
            'potential_revenue' => $idea->potential_revenue,
            'potential_revenue_formatted' => Money::format($idea->potential_revenue),
            'paying_customer_exists' => $idea->paying_customer_exists,
            'requested_by_client' => $idea->requested_by_client,
            'estimated_effort' => $idea->estimated_effort,
            'reuses_existing_work' => $idea->reuses_existing_work,
            'validated_demand' => $idea->validated_demand,
            'significant_cost_reduction' => $idea->significant_cost_reduction,
            'status' => $idea->status->value,
            'status_label' => $idea->status->label(),
            'activation_reason' => $idea->activation_reason,
            'can_activate' => $idea->passesActivationGate(),
            'created_at' => $idea->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function activity(ProjectActivity $activity): array
    {
        return [
            'id' => $activity->id,
            'project_id' => $activity->project_id,
            'project_name' => $activity->relationLoaded('project') ? $activity->project?->name : null,
            'type' => $activity->type,
            'summary' => $activity->summary,
            'source' => $activity->source->value,
            'occurred_at' => $activity->occurred_at->toIso8601String(),
        ];
    }
}
