<?php

namespace Tests\Unit\Domain;

use DateTimeImmutable;
use Domain\Auth\Actions\LoginAction;
use Domain\Auth\Contracts\CredentialVerifier;
use Domain\Auth\Contracts\TokenIssuer;
use Domain\Auth\Data\AuthTokenData;
use Domain\Auth\Data\LoginData;
use Domain\Auth\Exceptions\InvalidCredentialsException;
use Domain\Shared\ValueObjects\Email;
use Domain\User\Data\UserData;
use PHPUnit\Framework\TestCase;

/**
 * Pure domain test: no framework, no database. Contracts are replaced by fakes.
 */
final class LoginActionTest extends TestCase
{
    public function test_it_issues_a_token_for_valid_credentials(): void
    {
        $user = new UserData(7, 'Jane', new Email('jane@example.com'), null, new DateTimeImmutable);
        $issuer = new FakeTokenIssuer;

        $token = (new LoginAction(new FakeCredentialVerifier($user), $issuer))
            ->execute(new LoginData(new Email('jane@example.com'), 'secret', 'phone'));

        $this->assertSame('token-for-7-phone', $token->accessToken);
        $this->assertSame('Bearer', $token->tokenType);
    }

    public function test_it_rejects_invalid_credentials(): void
    {
        $this->expectException(InvalidCredentialsException::class);

        (new LoginAction(new FakeCredentialVerifier(null), new FakeTokenIssuer))
            ->execute(new LoginData(new Email('jane@example.com'), 'wrong', 'phone'));
    }
}

final readonly class FakeCredentialVerifier implements CredentialVerifier
{
    public function __construct(private ?UserData $user) {}

    public function verify(Email $email, string $password): ?UserData
    {
        return $this->user;
    }
}

final class FakeTokenIssuer implements TokenIssuer
{
    public function issue(UserData $user, string $deviceName): AuthTokenData
    {
        return new AuthTokenData("token-for-{$user->id}-{$deviceName}", new DateTimeImmutable('+1 hour'));
    }

    public function revoke(string $tokenId): void {}
}
