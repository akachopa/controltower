<?php

namespace App\Models;

use App\Enums\OpportunityStage;
use App\Enums\OpportunityType;
use Carbon\CarbonInterface;
use Database\Factories\RevenueOpportunityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $project_id
 * @property OpportunityType $type
 * @property int|null $potential_one_off
 * @property int|null $potential_mrr
 * @property int $probability
 * @property OpportunityStage $stage
 * @property CarbonInterface|null $expected_decision_at
 * @property string|null $notes
 */
#[Fillable([
    'project_id',
    'type',
    'potential_one_off',
    'potential_mrr',
    'probability',
    'stage',
    'expected_decision_at',
    'notes',
])]
class RevenueOpportunity extends Model
{
    /** @use HasFactory<RevenueOpportunityFactory> */
    use HasFactory, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => OpportunityType::class,
            'stage' => OpportunityStage::class,
            'potential_one_off' => 'integer',
            'potential_mrr' => 'integer',
            'probability' => 'integer',
            'expected_decision_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function isOpen(): bool
    {
        return $this->stage->isOpen();
    }

    public function weightedPotentialMrr(): ?int
    {
        if ($this->potential_mrr === null) {
            return null;
        }

        return (int) round($this->potential_mrr * ($this->probability / 100));
    }
}
