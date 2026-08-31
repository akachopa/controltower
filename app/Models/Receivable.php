<?php

namespace App\Models;

use App\Enums\ReceivableStatus;
use Carbon\CarbonInterface;
use Database\Factories\ReceivableFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $project_id
 * @property string|null $client_id
 * @property string $description
 * @property int|null $amount
 * @property CarbonInterface|null $issued_at
 * @property CarbonInterface|null $due_at
 * @property ReceivableStatus $status
 * @property int $paid_amount
 * @property CarbonInterface|null $paid_at
 * @property CarbonInterface|null $last_followup_at
 * @property CarbonInterface|null $next_followup_at
 */
#[Fillable([
    'project_id',
    'client_id',
    'description',
    'amount',
    'issued_at',
    'due_at',
    'status',
    'paid_amount',
    'paid_at',
    'last_followup_at',
    'next_followup_at',
])]
class Receivable extends Model
{
    /** @use HasFactory<ReceivableFactory> */
    use HasFactory, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReceivableStatus::class,
            'amount' => 'integer',
            'paid_amount' => 'integer',
            'issued_at' => 'datetime',
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
            'last_followup_at' => 'datetime',
            'next_followup_at' => 'datetime',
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

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }

    public function remainingAmount(): ?int
    {
        if ($this->amount === null) {
            return null;
        }

        return max(0, $this->amount - $this->paid_amount);
    }
}
