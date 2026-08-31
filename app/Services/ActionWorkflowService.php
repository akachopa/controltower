<?php

namespace App\Services;

use App\Enums\ActionStatus;
use App\Enums\ActivitySource;
use App\Enums\DoneNextState;
use App\Enums\ProjectStage;
use App\Models\Project;
use App\Models\ProjectAction;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class ActionWorkflowService
{
    public function __construct(
        private readonly PriorityScoringService $scoring,
        private readonly ProjectActivityService $activity,
        private readonly ProjectHealthService $health,
        private readonly StageTransitionService $stages,
        private readonly WaitingService $waiting,
        private readonly WipLimitService $wip,
    ) {}

    public function makePrimary(Project $project, ProjectAction $action): ProjectAction
    {
        ProjectAction::query()
            ->where('project_id', $project->id)
            ->where('id', '!=', $action->id)
            ->where('is_primary', true)
            ->update(['is_primary' => false]);

        $action->forceFill(['is_primary' => true])->save();
        $project->forceFill([
            'primary_next_action_id' => $action->id,
            'last_activity_at' => now(),
        ])->save();

        $project->load(['waitingItems', 'contracts', 'opportunities', 'receivables']);
        $this->scoring->apply($project, $action);
        $this->health->refresh($project->fresh(['primaryNextAction', 'waitingItems']));

        return $action->fresh();
    }

    public function start(ProjectAction $action, User $user, bool $wipOverride = false): ProjectAction
    {
        $project = $action->project()->with(['waitingItems', 'contracts', 'opportunities', 'receivables'])->firstOrFail();
        $this->wip->guard($project, $wipOverride);

        $action->forceFill([
            'status' => ActionStatus::InProgress,
            'started_at' => $action->started_at ?? now(),
        ])->save();

        $this->activity->record($project, 'ACTION_STARTED', 'Mulai: '.$action->title, $user);
        $this->scoring->apply($project, $action->fresh());
        $this->health->refresh($project->fresh(['primaryNextAction', 'waitingItems']));

        return $action->fresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function complete(
        ProjectAction $action,
        User $user,
        DoneNextState $next,
        array $payload = [],
        bool $wipOverride = false,
    ): ProjectAction {
        $project = $action->project()->with(['waitingItems', 'contracts', 'opportunities', 'receivables'])->firstOrFail();

        $action->forceFill([
            'status' => ActionStatus::Done,
            'completed_at' => now(),
            'is_primary' => false,
        ])->save();

        if ($project->primary_next_action_id === $action->id) {
            $project->forceFill(['primary_next_action_id' => null])->save();
        }

        $this->activity->record($project, 'ACTION_COMPLETED', 'Selesai: '.$action->title, $user);

        match ($next) {
            DoneNextState::AddNextAction => $this->addNextAction($project, $user, $payload),
            DoneNextState::StartWaiting => $this->startWaiting($project, $user, $payload),
            DoneNextState::InternalReview => $this->stages->transition($project, ProjectStage::InternalReview, $user, $wipOverride),
            DoneNextState::ClientReview => $this->stages->transition($project, ProjectStage::ClientReview, $user, $wipOverride),
            DoneNextState::Collection => $this->stages->transition($project, ProjectStage::Collection, $user, $wipOverride),
            DoneNextState::CloseProject => $this->stages->transition($project, ProjectStage::Closed, $user, $wipOverride),
            DoneNextState::DecideLater => null,
        };

        $this->health->refresh($project->fresh(['primaryNextAction', 'waitingItems', 'contracts', 'opportunities', 'receivables']));

        return $action->fresh();
    }

    public function snooze(ProjectAction $action, CarbonInterface $until, User $user): ProjectAction
    {
        $action->forceFill([
            'due_at' => $until,
            'status' => ActionStatus::Open,
        ])->save();

        $project = $action->project()->with(['waitingItems', 'contracts', 'opportunities', 'receivables'])->firstOrFail();
        $this->activity->record($project, 'ACTION_SNOOZED', 'Snooze: '.$action->title, $user, ActivitySource::Manual);
        $this->scoring->apply($project, $action->fresh());
        $this->health->refresh($project->fresh(['primaryNextAction', 'waitingItems']));

        return $action->fresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function addNextAction(Project $project, User $user, array $payload): void
    {
        $title = (string) ($payload['next_action_title'] ?? '');

        if ($title === '') {
            return;
        }

        $action = ProjectAction::query()->create([
            'project_id' => $project->id,
            'title' => $title,
            'type' => $payload['next_action_type'] ?? 'DO',
            'status' => ActionStatus::Open,
            'owner_user_id' => $user->id,
            'due_at' => $payload['next_action_due_at'] ?? null,
            'effort_level' => $payload['next_action_effort'] ?? 'UNKNOWN',
            'is_primary' => false,
            'source' => ActivitySource::Manual,
        ]);

        $this->makePrimary($project, $action);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function startWaiting(Project $project, User $user, array $payload): void
    {
        $this->waiting->start(
            $project,
            (string) ($payload['waiting_for_name'] ?? 'Client'),
            (string) ($payload['waiting_for_type'] ?? 'CLIENT'),
            isset($payload['next_followup_at']) ? Carbon::parse($payload['next_followup_at']) : null,
            isset($payload['expected_response_at']) ? Carbon::parse($payload['expected_response_at']) : null,
            isset($payload['stale_after_days']) ? (int) $payload['stale_after_days'] : null,
            $user,
        );

        $this->stages->transition($project, ProjectStage::Waiting, $user);
    }
}
