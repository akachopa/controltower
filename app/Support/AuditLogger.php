<?php

namespace App\Support;

use App\Enums\ActivitySource;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public static function record(
        Model $entity,
        string $action,
        ?array $before = null,
        ?array $after = null,
        ?string $projectId = null,
        ActivitySource $source = ActivitySource::Manual,
        ?User $user = null,
    ): AuditLog {
        $user ??= Auth::user();

        return AuditLog::query()->create([
            'user_id' => $user?->id,
            'project_id' => $projectId,
            'entity_type' => $entity::class,
            'entity_id' => (string) $entity->getKey(),
            'action' => $action,
            'before_jsonb' => $before,
            'after_jsonb' => $after,
            'source' => $source,
        ]);
    }
}
