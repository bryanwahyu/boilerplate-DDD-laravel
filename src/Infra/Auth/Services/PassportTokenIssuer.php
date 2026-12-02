<?php

namespace Infra\Auth\Services;

use Domain\Auth\Contracts\TokenIssuer;
use Domain\Auth\Data\AuthTokenData;
use Domain\User\Data\UserData;
use Infra\User\Models\User;
use Laravel\Passport\Passport;
use RuntimeException;

final class PassportTokenIssuer implements TokenIssuer
{
    public function issue(UserData $user, string $deviceName): AuthTokenData
    {
        $result = User::query()->findOrFail($user->id)->createToken($deviceName);

        $expiresAt = $result->getToken()->expires_at
            ?? throw new RuntimeException('Passport issued a token without an expiry.');

        return new AuthTokenData(
            accessToken: $result->accessToken,
            expiresAt: $expiresAt->toDateTimeImmutable(),
        );
    }

    public function revoke(string $tokenId): void
    {
        Passport::token()->newQuery()->whereKey($tokenId)->update(['revoked' => true]);
        Passport::refreshToken()->newQuery()->where('access_token_id', $tokenId)->update(['revoked' => true]);
    }
}
