<?php

namespace Domain\Auth\Data;

use DateTimeImmutable;
use Domain\Shared\Data\Data;

final readonly class AuthTokenData extends Data
{
    public function __construct(
        public string $accessToken,
        public DateTimeImmutable $expiresAt,
        public string $tokenType = 'Bearer',
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['token_type' => $this->tokenType, 'expires_at' => $this->expiresAt];
    }
}
