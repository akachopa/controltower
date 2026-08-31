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
 * @property string|null $project_id
 * @property string $type
 * @property string $summary
 * @property ActivitySource $source
 * @property CarbonInterface $occurred_at
 * @property array<string, mixed>|null $metadata
 * @property CarbonInterface $created_at
 */
#[Fillable([
    'project_id',
    'type',
    'summary',
    'source',
    'occurred_at',
    'metadata',
])]
class ProjectActivity extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'project_activity';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => ActivitySource::class,
            'occurred_at' => 'datetime',
            'created_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ProjectActivity $activity): void {
            if ($activity->created_at === null) {
                $activity->created_at = now();
            }

            if ($activity->occurred_at === null) {
                $activity->occurred_at = now();
            }
        });
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
