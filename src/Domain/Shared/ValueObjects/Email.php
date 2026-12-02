<?php

namespace Domain\Shared\ValueObjects;

use Domain\Shared\Exceptions\InvalidValueException;
use Stringable;

/**
 * A normalised (trimmed, lower-cased) and validated e-mail address.
 */
final readonly class Email implements Stringable
{
    public string $value;

    public function __construct(string $value)
    {
        $normalised = mb_strtolower(trim($value));

        if (filter_var($normalised, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidValueException('The e-mail address is invalid.');
        }

        $this->value = $normalised;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
