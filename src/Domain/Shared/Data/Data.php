<?php

namespace Domain\Shared\Data;

use BackedEnum;
use DateTimeInterface;
use JsonSerializable;
use Stringable;
use UnitEnum;

/**
 * Base Data Transfer Object.
 *
 * DTOs carry data across layer boundaries (HTTP -> Domain, Domain -> HTTP).
 * Subclasses are `final readonly` with promoted constructor properties, so a
 * DTO is immutable and always fully built.
 *
 * toArray() turns camelCase properties into snake_case keys and serialises
 * nested DTOs, value objects, enums and dates.
 */
abstract readonly class Data implements JsonSerializable
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $array = [];

        foreach (get_object_vars($this) as $property => $value) {
            $array[self::snake($property)] = self::normalise($value);
        }

        return $array;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    private static function normalise(mixed $value): mixed
    {
        return match (true) {
            $value instanceof self => $value->toArray(),
            $value instanceof BackedEnum => $value->value,
            $value instanceof UnitEnum => $value->name,
            $value instanceof DateTimeInterface => $value->format(DateTimeInterface::ATOM),
            $value instanceof Stringable => (string) $value,
            is_array($value) => array_map(self::normalise(...), $value),
            default => $value,
        };
    }

    private static function snake(string $property): string
    {
        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $property));
    }
}
