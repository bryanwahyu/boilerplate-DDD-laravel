<?php

namespace Domain\Shared\Enums;

use BackedEnum;

/**
 * Lists enum cases for validation rules (`Rule::in(Status::values())`) and select options.
 */
trait HasCaseResolve
{
    /**
     * Backing values for backed enums, case names for pure enums.
     *
     * @return list<int|string>
     */
    public static function values(): array
    {
        return is_subclass_of(self::class, BackedEnum::class)
            ? array_column(self::cases(), 'value')
            : array_column(self::cases(), 'name');
    }

    /**
     * Value => human readable label ("in_review" => "In Review").
     *
     * @return array<int|string, string>
     */
    public static function options(): array
    {
        $values = self::values();

        return array_combine($values, array_map(self::label(...), $values));
    }

    private static function label(int|string $value): string
    {
        $words = preg_replace(['/([a-z0-9])([A-Z])/', '/[_\-\s]+/'], ['$1 $2', ' '], (string) $value);

        return ucwords(strtolower(trim((string) $words)));
    }
}
