<?php

namespace Domain\User\Data;

use DateTimeImmutable;
use Domain\Shared\Data\Data;
use Domain\Shared\ValueObjects\Email;

/**
 * Public view of a user. Never carries the password hash or tokens.
 */
final readonly class UserData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public Email $email,
        public ?DateTimeImmutable $emailVerifiedAt,
        public DateTimeImmutable $createdAt,
    ) {}
}
