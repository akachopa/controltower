<?php

namespace App\Services;

use App\Enums\IdeaStatus;
use App\Enums\PriorityLane;
use App\Enums\ProjectCategory;
use App\Enums\ProjectStage;
use App\Exceptions\IdeaActivationBlockedException;
use App\Models\Idea;
use App\Models\Project;
use App\Models\User;

class IdeaService
{
    public function __construct(
        private readonly WipLimitService $wip,
        private readonly ProjectActivityService $activity,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function capture(User $user, array $payload): Idea
    {
        return Idea::query()->create([
            ...$payload,
            'user_id' => $user->id,
            'status' => $payload['status'] ?? IdeaStatus::Captured->value,
        ]);
    }

    public function park(Idea $idea): Idea
    {
        $idea->forceFill(['status' => IdeaStatus::Parked])->save();

        return $idea;
    }

    public function activate(Idea $idea, User $user, bool $ownerOverride = false, ?string $reason = null, bool $wipOverride = false): Project
    {
        if (! $idea->passesActivationGate($ownerOverride)) {
            throw new IdeaActivationBlockedException(
                'Ide baru tidak boleh langsung development. Butuh paying customer, kebutuhan client, demand tervalidasi, pengurangan biaya signifikan, atau override owner.',
            );
        }

        $project = new Project([
            'name' => $idea->title,
            'description' => $idea->problem,
            'category' => ProjectCategory::ProductExperiment,
            'stage' => ProjectStage::Opportunity,
            'priority_lane' => PriorityLane::Experiment,
            'strategic_importance' => 20,
            'owner_user_id' => $user->id,
            'is_private' => true,
            'metadata' => [
                'from_idea_id' => $idea->id,
                'activation_reason' => $reason,
            ],
        ]);

        $this->wip->guard($project, $wipOverride, ProjectStage::Opportunity);

        $project->save();

        $idea->forceFill([
            'status' => IdeaStatus::Approved,
            'activation_reason' => $reason,
        ])->save();

        $this->activity->record($project, 'IDEA_ACTIVATED', 'Ide diaktifkan: '.$idea->title, $user);

        return $project;
    }
}
