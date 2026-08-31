<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Enums\OpportunityStage;
use App\Enums\ReceivableStatus;
use App\Models\Contract;
use App\Models\Payment;
use App\Models\Receivable;
use App\Models\RevenueOpportunity;
use App\Models\User;
use App\Support\Money;

class RevenueSummaryService
{
    /**
     * @return array{
     *     active_mrr: int,
     *     potential_mrr: int,
     *     weighted_potential_mrr: int,
     *     receivable: int|null,
     *     collected_this_month: int,
     *     active_mrr_formatted: string,
     *     potential_mrr_formatted: string,
     *     weighted_potential_mrr_formatted: string,
     *     receivable_formatted: string,
     *     collected_this_month_formatted: string
     * }
     */
    public function summarize(?User $user = null): array
    {
        $activeMrr = $this->activeMrr($user);
        $potentialMrr = $this->potentialMrr($user);
        $weighted = $this->weightedPotentialMrr($user);
        $receivable = $this->openReceivableTotal($user);
        $collected = $this->collectedThisMonth($user);

        return [
            'active_mrr' => $activeMrr,
            'potential_mrr' => $potentialMrr,
            'weighted_potential_mrr' => $weighted,
            'receivable' => $receivable,
            'collected_this_month' => $collected,
            'active_mrr_formatted' => Money::formatOrDash($activeMrr),
            'potential_mrr_formatted' => Money::formatOrDash($potentialMrr),
            'weighted_potential_mrr_formatted' => Money::formatOrDash($weighted),
            'receivable_formatted' => Money::formatOrDash($receivable),
            'collected_this_month_formatted' => Money::formatOrDash($collected),
        ];
    }

    public function activeMrr(?User $user = null): int
    {
        $query = Contract::query()
            ->where('status', ContractStatus::Active->value)
            ->where('contract_type', ContractType::RecurringMonthly->value);

        if ($user !== null) {
            $query->whereHas('project', fn ($q) => $q->where('owner_user_id', $user->id));
        }

        return (int) $query->sum('tracked_net_amount');
    }

    public function potentialMrr(?User $user = null): int
    {
        $query = RevenueOpportunity::query()
            ->whereNotIn('stage', [OpportunityStage::Won->value, OpportunityStage::Lost->value])
            ->whereNotNull('potential_mrr');

        if ($user !== null) {
            $query->whereHas('project', fn ($q) => $q->where('owner_user_id', $user->id));
        }

        return (int) $query->sum('potential_mrr');
    }

    public function weightedPotentialMrr(?User $user = null): int
    {
        $query = RevenueOpportunity::query()
            ->whereNotIn('stage', [OpportunityStage::Won->value, OpportunityStage::Lost->value])
            ->whereNotNull('potential_mrr');

        if ($user !== null) {
            $query->whereHas('project', fn ($q) => $q->where('owner_user_id', $user->id));
        }

        return (int) $query->get()->sum(
            fn (RevenueOpportunity $opportunity): int => $opportunity->weightedPotentialMrr() ?? 0,
        );
    }

    public function openReceivableTotal(?User $user = null): ?int
    {
        $query = Receivable::query()
            ->whereIn('status', [
                ReceivableStatus::Expected->value,
                ReceivableStatus::Issued->value,
                ReceivableStatus::Partial->value,
                ReceivableStatus::Overdue->value,
            ]);

        if ($user !== null) {
            $query->whereHas('project', fn ($q) => $q->where('owner_user_id', $user->id));
        }

        $receivables = $query->get();

        if ($receivables->isEmpty()) {
            return 0;
        }

        $known = $receivables->filter(fn (Receivable $receivable): bool => $receivable->amount !== null);

        if ($known->isEmpty()) {
            return null;
        }

        return (int) $known->sum(fn (Receivable $receivable): int => $receivable->remainingAmount() ?? 0);
    }

    public function collectedThisMonth(?User $user = null): int
    {
        $query = Payment::query()
            ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()]);

        if ($user !== null) {
            $query->whereHas('project', fn ($q) => $q->where('owner_user_id', $user->id));
        }

        return (int) $query->sum('amount');
    }
}
