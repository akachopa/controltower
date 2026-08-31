<?php

namespace App\Models;

use App\Enums\WaitingStatus;
use App\Enums\WaitingType;
use Carbon\CarbonInterface;
use Database\Factories\WaitingItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $project_id
 * @property WaitingType $waiting_for_type
 * @property string $waiting_for_name
 * @property CarbonInterface $waiting_since
 * @property CarbonInterface|null $last_contact_at
 * @property CarbonInterface|null $next_followup_at
 * @property CarbonInterface|null $expected_response_at
 * @property int $followup_count
 * @property int $stale_after_days
 * @property WaitingStatus $status
 */
#[Fillable([
    'project_id',
    'waiting_for_type',
    'waiting_for_name',
    'waiting_since',
    'last_contact_at',
    'next_followup_at',
    'expected_response_at',
    'followup_count',
    'stale_after_days',
    'status',
])]
class WaitingItem extends Model
{
    /** @use HasFactory<WaitingItemFactory> */
    use HasFactory, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waiting_for_type' => WaitingType::class,
            'status' => WaitingStatus::class,
            'waiting_since' => 'datetime',
            'last_contact_at' => 'datetime',
            'next_followup_at' => 'datetime',
            'expected_response_at' => 'datetime',
            'followup_count' => 'integer',
            'stale_after_days' => 'integer',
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
     * @param  Builder<WaitingItem>  $query
     * @return Builder<WaitingItem>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', '!=', WaitingStatus::Resolved->value);
    }

    public function isFollowUpDue(): bool
    {
        return $this->next_followup_at !== null
            && $this->next_followup_at->lte(now())
            && $this->status !== WaitingStatus::Resolved;
    }

    public function isStale(): bool
    {
        return $this->waiting_since
            ->copy()
            ->addDays($this->stale_after_days)
            ->lte(now())
            && $this->status !== WaitingStatus::Resolved;
    }

    public function ageInDays(): int
    {
        return (int) $this->waiting_since->diffInDays(now());
    }
}
