<?php

namespace App\Services;

use App\Enums\ActivitySource;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\User;

class ProjectActivityService
{
    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function record(
        ?Project $project,
        string $type,
        string $summary,
        ?User $user = null,
        ActivitySource $source = ActivitySource::System,
        ?array $metadata = null,
    ): ProjectActivity {
        if ($project !== null) {
            $project->forceFill(['last_activity_at' => now()])->save();
        }

        return ProjectActivity::query()->create([
            'project_id' => $project?->id,
            'type' => $type,
            'summary' => $summary,
            'source' => $source,
            'occurred_at' => now(),
            'metadata' => $metadata ?? ($user ? ['user_id' => $user->id] : null),
        ]);
    }
}
