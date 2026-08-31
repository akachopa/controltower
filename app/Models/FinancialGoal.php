<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\FinancialGoalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property int $user_id
 * @property string $name
 * @property int $target_amount
 * @property int|null $current_amount
 * @property CarbonInterface|null $target_date
 * @property string $visibility
 */
#[Fillable([
    'user_id',
    'name',
    'target_amount',
    'current_amount',
    'target_date',
    'visibility',
])]
class FinancialGoal extends Model
{
    /** @use HasFactory<FinancialGoalFactory> */
    use HasFactory, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_amount' => 'integer',
            'current_amount' => 'integer',
            'target_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function remainingAmount(): ?int
    {
        if ($this->current_amount === null) {
            return $this->target_amount;
        }

        return max(0, $this->target_amount - $this->current_amount);
    }

    public function progressPercent(): ?float
    {
        if ($this->current_amount === null || $this->target_amount === 0) {
            return null;
        }

        return round(($this->current_amount / $this->target_amount) * 100, 1);
    }
}
