<?php

namespace App\Support;

final class Money
{
    public static function format(?int $amount): ?string
    {
        if ($amount === null) {
            return null;
        }

        return 'Rp'.number_format($amount, 0, ',', '.');
    }

    public static function formatOrDash(?int $amount): string
    {
        return self::format($amount) ?? '—';
    }
}
