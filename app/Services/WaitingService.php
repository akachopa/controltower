<?php

namespace App\Services;

use App\Enums\WaitingStatus;
use App\Models\Project;
use App\Models\User;
use App\Models\WaitingItem;
use Carbon\CarbonInterface;

class WaitingService
{
    public function __construct(
        private readonly ProjectActivityService $activity,
        private readonly ProjectHealthService $health,
    ) {}

    public function refreshOpenItems(): void
    {
        WaitingItem::query()
            ->open()
            ->with('project')
            ->get()
            ->each(function (WaitingItem $item): void {
                $status = $this->resolveStatus($item);

                if ($item->status !== $status) {
                    $item->status = $status;
                    $item->save();
                }

                if ($item->project) {
                    $this->health->refresh($item->project);
                }
            });
    }

    public function resolveStatus(WaitingItem $item): WaitingStatus
    {
        if ($item->status === WaitingStatus::Resolved) {
            return WaitingStatus::Resolved;
        }

        if ($item->isStale()) {
            return WaitingStatus::Stale;
        }

        if ($item->isFollowUpDue()) {
            return WaitingStatus::FollowUpDue;
        }

        if ($item->status === WaitingStatus::Snoozed
            && $item->next_followup_at !== null
            && $item->next_followup_at->gt(now())) {
            return WaitingStatus::Snoozed;
        }

        return WaitingStatus::Open;
    }

    public function isStale(WaitingItem $item): bool
    {
        return $item->isStale();
    }

    public function start(
        Project $project,
        string $waitingForName,
        string $waitingForType,
        ?CarbonInterface $nextFollowupAt = null,
        ?CarbonInterface $expectedResponseAt = null,
        ?int $staleAfterDays = null,
        ?User $user = null,
    ): WaitingItem {
        $item = WaitingItem::query()->create([
            'project_id' => $project->id,
            'waiting_for_type' => $waitingForType,
            'waiting_for_name' => $waitingForName,
            'waiting_since' => now(),
            'next_followup_at' => $nextFollowupAt ?? now()->addDays(2),
            'expected_response_at' => $expectedResponseAt,
            'followup_count' => 0,
            'stale_after_days' => $staleAfterDays ?? (int) config('controltower.waiting.default_stale_after_days'),
            'status' => WaitingStatus::Open,
        ]);

        $project->forceFill([
            'last_activity_at' => now(),
        ])->save();

        $this->activity->record($project, 'WAITING_STARTED', 'Menunggu '.$waitingForName, $user);
        $this->health->refresh($project->fresh(['waitingItems', 'primaryNextAction', 'contracts', 'opportunities', 'receivables']));

        return $item;
    }

    public function markContacted(WaitingItem $item, ?CarbonInterface $nextFollowupAt = null, ?User $user = null): WaitingItem
    {
        $item->forceFill([
            'last_contact_at' => now(),
            'followup_count' => $item->followup_count + 1,
            'next_followup_at' => $nextFollowupAt ?? now()->addDays(2),
            'status' => WaitingStatus::Open,
        ])->save();

        $this->activity->record($item->project, 'WAITING_CONTACTED', 'Follow-up ke '.$item->waiting_for_name, $user);

        return $item->fresh();
    }

    public function snooze(WaitingItem $item, CarbonInterface $until, ?User $user = null): WaitingItem
    {
        $item->forceFill([
            'next_followup_at' => $until,
            'status' => WaitingStatus::Snoozed,
        ])->save();

        $this->activity->record($item->project, 'WAITING_SNOOZED', 'Waiting di-snooze', $user);

        return $item->fresh();
    }

    public function resolve(WaitingItem $item, ?User $user = null): WaitingItem
    {
        $item->forceFill([
            'status' => WaitingStatus::Resolved,
        ])->save();

        $this->activity->record($item->project, 'WAITING_RESOLVED', 'Response diterima dari '.$item->waiting_for_name, $user);
        $this->health->refresh($item->project()->with(['waitingItems', 'primaryNextAction', 'contracts', 'opportunities', 'receivables'])->first());

        return $item->fresh();
    }

    public function followUpDueCount(?User $user = null): int
    {
        $query = WaitingItem::query()
            ->open()
            ->where(function ($q): void {
                $q->where('status', WaitingStatus::FollowUpDue->value)
                    ->orWhere(function ($due): void {
                        $due->whereNotNull('next_followup_at')
                            ->where('next_followup_at', '<=', now());
                    });
            });

        if ($user !== null) {
            $query->whereHas('project', fn ($q) => $q->where('owner_user_id', $user->id));
        }

        return $query->count();
    }
}
