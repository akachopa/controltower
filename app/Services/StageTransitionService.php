<?php

namespace App\Services;

use App\Enums\ActivitySource;
use App\Enums\ProjectStage;
use App\Models\Project;
use App\Models\ProjectDecision;
use App\Models\User;

class StageTransitionService
{
    public function __construct(
        private readonly ProjectActivityService $activity,
        private readonly ProjectHealthService $health,
        private readonly WipLimitService $wip,
    ) {}

    public function transition(
        Project $project,
        ProjectStage $stage,
        ?User $user = null,
        bool $wipOverride = false,
        ?string $reason = null,
    ): Project {
        if ($project->stage === $stage) {
            return $project;
        }

        $this->wip->guard($project, $wipOverride, $stage);

        $from = $project->stage;
        $project->forceFill([
            'stage' => $stage,
            'stage_changed_at' => now(),
            'last_activity_at' => now(),
        ])->save();

        $this->activity->record(
            $project,
            'STAGE_CHANGED',
            'Stage '.$from->label().' → '.$stage->label(),
            $user,
            ActivitySource::Manual,
            ['from' => $from->value, 'to' => $stage->value, 'reason' => $reason],
        );

        if ($reason) {
            ProjectDecision::query()->create([
                'project_id' => $project->id,
                'decision' => 'Pindah ke '.$stage->label(),
                'reason' => $reason,
                'decided_by' => $user !== null ? $user->id : $project->owner_user_id,
                'decided_at' => now(),
            ]);
        }

        return $this->health->refresh($project->fresh([
            'primaryNextAction',
            'waitingItems',
            'contracts',
            'opportunities',
            'receivables',
        ])) ?? $project;
    }
}
