<?php

namespace App\Models;

use App\Enums\ActionStatus;
use App\Enums\ActionType;
use App\Enums\ActivitySource;
use App\Enums\EffortLevel;
use Carbon\CarbonInterface;
use Database\Factories\ProjectActionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $project_id
 * @property string $title
 * @property ActionType $type
 * @property ActionStatus $status
 * @property int $owner_user_id
 * @property CarbonInterface|null $due_at
 * @property CarbonInterface|null $started_at
 * @property CarbonInterface|null $completed_at
 * @property EffortLevel $effort_level
 * @property int $cash_proximity
 * @property int $revenue_impact
 * @property int $recurring_protection
 * @property int $urgency
 * @property int $waiting_age
 * @property int $strategic_importance
 * @property int $priority_score
 * @property bool $is_primary
 * @property ActivitySource $source
 * @property list<string>|null $why_now
 */
#[Fillable([
    'project_id',
    'title',
    'type',
    'status',
    'owner_user_id',
    'due_at',
    'started_at',
    'completed_at',
    'effort_level',
    'cash_proximity',
    'revenue_impact',
    'recurring_protection',
    'urgency',
    'waiting_age',
    'strategic_importance',
    'priority_score',
    'is_primary',
    'source',
    'why_now',
])]
class ProjectAction extends Model
{
    /** @use HasFactory<ProjectActionFactory> */
    use HasFactory, HasUlids;

    protected $table = 'actions';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ActionType::class,
            'status' => ActionStatus::class,
            'effort_level' => EffortLevel::class,
            'source' => ActivitySource::class,
            'due_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'cash_proximity' => 'integer',
            'revenue_impact' => 'integer',
            'recurring_protection' => 'integer',
            'urgency' => 'integer',
            'waiting_age' => 'integer',
            'strategic_importance' => 'integer',
            'priority_score' => 'integer',
            'is_primary' => 'boolean',
            'why_now' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    /**
     * @param  Builder<ProjectAction>  $query
     * @return Builder<ProjectAction>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [ActionStatus::Open->value, ActionStatus::InProgress->value]);
    }

    public function isOverdue(): bool
    {
        return $this->due_at !== null && $this->due_at->lt(now());
    }
}
