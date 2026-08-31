<?php

namespace App\Models;

use App\Enums\PriorityLane;
use App\Enums\ProjectCategory;
use App\Enums\ProjectHealth;
use App\Enums\ProjectStage;
use Carbon\CarbonInterface;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property ProjectCategory $category
 * @property ProjectStage $stage
 * @property PriorityLane $priority_lane
 * @property ProjectHealth $health
 * @property string|null $health_reason
 * @property int $strategic_importance
 * @property int|null $priority_override
 * @property string|null $priority_override_reason
 * @property string|null $client_id
 * @property int $owner_user_id
 * @property string|null $primary_next_action_id
 * @property CarbonInterface|null $started_at
 * @property CarbonInterface|null $target_date
 * @property CarbonInterface|null $last_activity_at
 * @property CarbonInterface $stage_changed_at
 * @property bool $is_private
 * @property bool $is_archived
 * @property array<string, mixed>|null $metadata
 */
#[Fillable([
    'name',
    'slug',
    'description',
    'category',
    'stage',
    'priority_lane',
    'health',
    'health_reason',
    'strategic_importance',
    'priority_override',
    'priority_override_reason',
    'client_id',
    'owner_user_id',
    'primary_next_action_id',
    'started_at',
    'target_date',
    'last_activity_at',
    'stage_changed_at',
    'is_private',
    'is_archived',
    'metadata',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, HasUlids;

    protected static function booted(): void
    {
        static::creating(function (Project $project): void {
            if (blank($project->slug)) {
                $project->slug = Str::slug($project->name).'-'.Str::lower(Str::random(5));
            }

            if ($project->stage_changed_at === null) {
                $project->stage_changed_at = now();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ProjectCategory::class,
            'stage' => ProjectStage::class,
            'priority_lane' => PriorityLane::class,
            'health' => ProjectHealth::class,
            'strategic_importance' => 'integer',
            'priority_override' => 'integer',
            'started_at' => 'datetime',
            'target_date' => 'datetime',
            'last_activity_at' => 'datetime',
            'stage_changed_at' => 'datetime',
            'is_private' => 'boolean',
            'is_archived' => 'boolean',
            'metadata' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<ProjectAction, $this>
     */
    public function primaryNextAction(): BelongsTo
    {
        return $this->belongsTo(ProjectAction::class, 'primary_next_action_id');
    }

    /**
     * @return HasMany<ProjectAction, $this>
     */
    public function actions(): HasMany
    {
        return $this->hasMany(ProjectAction::class);
    }

    /**
     * @return HasMany<WaitingItem, $this>
     */
    public function waitingItems(): HasMany
    {
        return $this->hasMany(WaitingItem::class);
    }

    /**
     * @return HasMany<Contract, $this>
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    /**
     * @return HasMany<RevenueOpportunity, $this>
     */
    public function opportunities(): HasMany
    {
        return $this->hasMany(RevenueOpportunity::class);
    }

    /**
     * @return HasMany<Receivable, $this>
     */
    public function receivables(): HasMany
    {
        return $this->hasMany(Receivable::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<ProjectDecision, $this>
     */
    public function decisions(): HasMany
    {
        return $this->hasMany(ProjectDecision::class);
    }

    /**
     * @return HasMany<ProjectNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(ProjectNote::class);
    }

    /**
     * @return HasMany<ProjectActivity, $this>
     */
    public function activity(): HasMany
    {
        return $this->hasMany(ProjectActivity::class);
    }

    /**
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_archived', false)
            ->whereNotIn('stage', [ProjectStage::Closed->value, ProjectStage::Parked->value]);
    }

    public function isParked(): bool
    {
        return $this->stage === ProjectStage::Parked
            || $this->priority_lane === PriorityLane::Park;
    }

    public function isDevelopmentWork(): bool
    {
        return $this->category->isDevelopment()
            && in_array($this->stage, [
                ProjectStage::Delivery,
                ProjectStage::InternalReview,
                ProjectStage::Committed,
            ], true)
            && ! $this->is_archived
            && ! $this->isParked();
    }

    public function trackedMonthlyNet(): ?int
    {
        $contract = $this->contracts
            ->first(fn (Contract $contract): bool => $contract->isActiveRecurring());

        return $contract?->tracked_net_amount;
    }

    public function potentialMrr(): ?int
    {
        $opportunity = $this->opportunities
            ->first(fn (RevenueOpportunity $opportunity): bool => $opportunity->isOpen() && $opportunity->potential_mrr !== null);

        return $opportunity?->potential_mrr;
    }
}
