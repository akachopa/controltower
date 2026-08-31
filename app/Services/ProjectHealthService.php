<?php

namespace App\Services;

use App\Enums\ProjectHealth;
use App\Enums\ProjectStage;
use App\Enums\WaitingStatus;
use App\Models\Project;
use App\Models\WaitingItem;

class ProjectHealthService
{
    public function refresh(?Project $project): ?Project
    {
        if ($project === null) {
            return null;
        }

        $project->loadMissing(['primaryNextAction', 'waitingItems']);

        [$health, $reason] = $this->evaluate($project);

        if ($project->health !== $health || $project->health_reason !== $reason) {
            $project->forceFill([
                'health' => $health,
                'health_reason' => $reason,
            ])->save();
        }

        return $project;
    }

    /**
     * @return array{0: ProjectHealth, 1: string}
     */
    public function evaluate(Project $project): array
    {
        $override = $project->metadata['health_override'] ?? null;

        if (is_string($override) && $override === ProjectHealth::Red->value) {
            return [ProjectHealth::Red, $project->metadata['health_override_reason'] ?? 'Override owner: RED'];
        }

        $action = $project->primaryNextAction;
        $openWaiting = $project->waitingItems
            ->first(fn (WaitingItem $item): bool => $item->status !== WaitingStatus::Resolved);

        if ($action?->isOverdue() && $action->due_at?->lt(now()->subDays(7))) {
            return [ProjectHealth::Red, 'Overdue signifikan'];
        }

        if (($project->metadata['critical_incident'] ?? false) === true) {
            return [ProjectHealth::Red, 'Incident kritis'];
        }

        if ($openWaiting?->isStale()) {
            return [ProjectHealth::Yellow, 'Waiting terlalu lama ('.$openWaiting->ageInDays().' hari)'];
        }

        if ($action === null && ! in_array($project->stage, [ProjectStage::Parked, ProjectStage::Closed], true)) {
            return [ProjectHealth::Yellow, 'Primary next action kosong'];
        }

        if ($project->last_activity_at !== null && $project->last_activity_at->lt(now()->subDays(14))
            && ! in_array($project->stage, [ProjectStage::Parked, ProjectStage::Closed, ProjectStage::Recurring], true)) {
            return [ProjectHealth::Yellow, 'Project stagnan'];
        }

        if ($project->stage === ProjectStage::Recurring && $action?->isOverdue()) {
            return [ProjectHealth::Yellow, 'Recurring mulai berisiko'];
        }

        if ($action?->isOverdue()) {
            return [ProjectHealth::Yellow, 'Next action overdue'];
        }

        if ($action !== null && ! $action->isOverdue() && $openWaiting === null) {
            return [ProjectHealth::Green, 'Next action jelas, tidak overdue, tidak ada blocker kritis'];
        }

        if ($openWaiting !== null && ! $openWaiting->isStale()) {
            return [ProjectHealth::Green, 'Menunggu pihak lain, follow-up masih dalam batas'];
        }

        return [ProjectHealth::Green, 'Next action jelas, tidak overdue, tidak ada blocker kritis'];
    }
}
