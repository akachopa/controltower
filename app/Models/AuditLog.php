<?php

namespace App\Models;

use App\Enums\ActivitySource;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property int|null $user_id
 * @property string|null $project_id
 * @property string $entity_type
 * @property string $entity_id
 * @property string $action
 * @property array<string, mixed>|null $before_jsonb
 * @property array<string, mixed>|null $after_jsonb
 * @property ActivitySource $source
 * @property CarbonInterface $created_at
 */
#[Fillable([
    'user_id',
    'project_id',
    'entity_type',
    'entity_id',
    'action',
    'before_jsonb',
    'after_jsonb',
    'source',
])]
class AuditLog extends Model
{
    use HasUlids;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => ActivitySource::class,
            'before_jsonb' => 'array',
            'after_jsonb' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (AuditLog $log): void {
            if ($log->created_at === null) {
                $log->created_at = now();
            }
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
