<?php

namespace App\Enums\Concerns;

trait HasLabel
{
    abstract public function label(): string;

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
            ],
            static::cases(),
        );
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(static::cases(), 'value');
    }
}
