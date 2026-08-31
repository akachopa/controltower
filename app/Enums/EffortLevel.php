<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum EffortLevel: string
{
    use HasLabel;

    case FifteenMin = 'FIFTEEN_MIN';
    case OneHour = 'ONE_HOUR';
    case HalfDay = 'HALF_DAY';
    case OneDay = 'ONE_DAY';
    case MultiDay = 'MULTI_DAY';
    case Unknown = 'UNKNOWN';

    public function label(): string
    {
        return match ($this) {
            self::FifteenMin => '< 15 menit',
            self::OneHour => '< 1 jam',
            self::HalfDay => 'Setengah hari',
            self::OneDay => '1 hari',
            self::MultiDay => 'Beberapa hari',
            self::Unknown => 'Belum diketahui',
        };
    }

    public function penalty(): int
    {
        return match ($this) {
            self::FifteenMin => 0,
            self::OneHour => 2,
            self::HalfDay => 5,
            self::OneDay => 8,
            self::MultiDay => 12,
            self::Unknown => 15,
        };
    }

    public function isDeepWork(): bool
    {
        return in_array($this, [self::HalfDay, self::OneDay, self::MultiDay], true);
    }
}
