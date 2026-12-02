<?php

namespace Domain\Auth\Actions;

use Domain\Auth\Contracts\TokenIssuer;

final readonly class LogoutAction
{
    public function __construct(private TokenIssuer $tokens) {}

    public function execute(string $tokenId): void
    {
        $this->tokens->revoke($tokenId);
    }
}
