<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Models\ProjectAction;
use App\Services\PriorityScoringService;
use App\Services\ProjectHealthService;
use App\Services\WaitingService;
use Illuminate\Console\Command;

class RefreshControlTowerState extends Command
{
    protected $signature = 'controltower:refresh-state';

    protected $description = 'Refresh waiting status, project health, and action scores';

    public function handle(
        WaitingService $waiting,
        ProjectHealthService $health,
        PriorityScoringService $scoring,
    ): int {
        $waiting->refreshOpenItems();

        Project::query()
            ->with(['primaryNextAction', 'waitingItems', 'contracts', 'opportunities', 'receivables'])
            ->where('is_archived', false)
            ->each(function (Project $project) use ($health, $scoring): void {
                $health->refresh($project);

                if ($project->primaryNextAction instanceof ProjectAction) {
                    $scoring->apply($project, $project->primaryNextAction);
                }
            });

        $this->info('Control Tower state refreshed.');

        return self::SUCCESS;
    }
}
