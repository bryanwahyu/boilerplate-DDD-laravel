<?php

namespace Domain\Auth\Contracts;

use Domain\Auth\Data\AuthTokenData;
use Domain\User\Data\UserData;

interface TokenIssuer
{
    public function issue(UserData $user, string $deviceName): AuthTokenData;

    public function revoke(string $tokenId): void;
}
