<?php

namespace App\Models;

use App\Enums\BillingCycle;
use App\Enums\ContractStatus;
use App\Enums\ContractType;
use Carbon\CarbonInterface;
use Database\Factories\ContractFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $project_id
 * @property string|null $client_id
 * @property ContractType $contract_type
 * @property int|null $gross_amount
 * @property int|null $tracked_net_amount
 * @property BillingCycle|null $billing_cycle
 * @property CarbonInterface|null $starts_at
 * @property CarbonInterface|null $ends_at
 * @property CarbonInterface|null $next_billing_at
 * @property ContractStatus $status
 * @property string|null $notes
 */
#[Fillable([
    'project_id',
    'client_id',
    'contract_type',
    'gross_amount',
    'tracked_net_amount',
    'billing_cycle',
    'starts_at',
    'ends_at',
    'next_billing_at',
    'status',
    'notes',
])]
class Contract extends Model
{
    /** @use HasFactory<ContractFactory> */
    use HasFactory, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'contract_type' => ContractType::class,
            'status' => ContractStatus::class,
            'billing_cycle' => BillingCycle::class,
            'gross_amount' => 'integer',
            'tracked_net_amount' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'next_billing_at' => 'datetime',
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
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function isActiveRecurring(): bool
    {
        return $this->status === ContractStatus::Active
            && $this->contract_type === ContractType::RecurringMonthly;
    }
}
