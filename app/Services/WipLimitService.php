<?php

namespace App\Services;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStage;
use App\Exceptions\WipLimitExceededException;
use App\Models\Project;

class WipLimitService
{
    public function activeDevelopmentCount(?int $ownerUserId = null): int
    {
        $query = Project::query()
            ->where('is_archived', false)
            ->whereIn('category', [
                ProjectCategory::ClientProject->value,
                ProjectCategory::ProductExperiment->value,
            ])
            ->whereIn('stage', [
                ProjectStage::Delivery->value,
                ProjectStage::InternalReview->value,
            ]);

        if ($ownerUserId !== null) {
            $query->where('owner_user_id', $ownerUserId);
        }

        return $query->count();
    }

    public function isDevelopment(Project $project): bool
    {
        return $project->category->isDevelopment();
    }

    public function wouldExceed(Project $project, ?ProjectStage $nextStage = null): bool
    {
        $stage = $nextStage ?? $project->stage;

        $becomesActive = $project->category->isDevelopment()
            && in_array($stage, [ProjectStage::Delivery, ProjectStage::InternalReview], true)
            && ! $project->is_archived;

        if (! $becomesActive) {
            return false;
        }

        $alreadyCounted = $project->exists
            && $project->category->isDevelopment()
            && in_array($project->stage, [ProjectStage::Delivery, ProjectStage::InternalReview], true)
            && ! $project->is_archived;

        if ($alreadyCounted) {
            return false;
        }

        return $this->activeDevelopmentCount($project->owner_user_id) >= (int) config('controltower.wip.active_development');
    }

    public function guard(Project $project, bool $override = false, ?ProjectStage $nextStage = null): void
    {
        if ($override || ! $this->wouldExceed($project, $nextStage)) {
            return;
        }

        throw new WipLimitExceededException(
            $this->activeDevelopmentCount($project->owner_user_id),
            (int) config('controltower.wip.active_development'),
        );
    }
}
