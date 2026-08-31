<?php

namespace App\Models;

use App\Enums\IdeaStatus;
use Carbon\CarbonInterface;
use Database\Factories\IdeaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property int $user_id
 * @property string $title
 * @property string|null $problem
 * @property string|null $target_user
 * @property string|null $evidence
 * @property int|null $potential_revenue
 * @property bool $paying_customer_exists
 * @property bool $requested_by_client
 * @property string|null $estimated_effort
 * @property bool $reuses_existing_work
 * @property bool $validated_demand
 * @property bool $significant_cost_reduction
 * @property IdeaStatus $status
 * @property string|null $activation_reason
 * @property CarbonInterface|null $created_at
 */
#[Fillable([
    'user_id',
    'title',
    'problem',
    'target_user',
    'evidence',
    'potential_revenue',
    'paying_customer_exists',
    'requested_by_client',
    'estimated_effort',
    'reuses_existing_work',
    'validated_demand',
    'significant_cost_reduction',
    'status',
    'activation_reason',
])]
class Idea extends Model
{
    /** @use HasFactory<IdeaFactory> */
    use HasFactory, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => IdeaStatus::class,
            'potential_revenue' => 'integer',
            'paying_customer_exists' => 'boolean',
            'requested_by_client' => 'boolean',
            'reuses_existing_work' => 'boolean',
            'validated_demand' => 'boolean',
            'significant_cost_reduction' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function passesActivationGate(bool $ownerOverride = false): bool
    {
        return $ownerOverride
            || $this->paying_customer_exists
            || $this->requested_by_client
            || $this->validated_demand
            || $this->significant_cost_reduction;
    }
}
