<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;

final class Timezone
{
    public static function userTimezone(?User $user = null): string
    {
        $user ??= Auth::user();

        return $user?->timezone ?: 'Asia/Jakarta';
    }

    public static function format(?CarbonInterface $date, ?User $user = null, string $format = 'd M Y H:i'): ?string
    {
        if ($date === null) {
            return null;
        }

        return $date->timezone(self::userTimezone($user))->format($format);
    }

    public static function formatDate(?CarbonInterface $date, ?User $user = null): ?string
    {
        return self::format($date, $user, 'd M Y');
    }
}
