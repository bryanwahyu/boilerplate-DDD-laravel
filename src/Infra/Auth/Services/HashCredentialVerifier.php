<?php

namespace Infra\Auth\Services;

use Domain\Auth\Contracts\CredentialVerifier;
use Domain\Shared\ValueObjects\Email;
use Domain\User\Data\UserData;
use Illuminate\Contracts\Hashing\Hasher;
use Infra\User\Models\User;
use Infra\User\Repositories\EloquentUserRepository;
use SensitiveParameter;

final class HashCredentialVerifier implements CredentialVerifier
{
    private static ?string $dummyHash = null;

    public function __construct(private readonly Hasher $hasher) {}

    public function verify(Email $email, #[SensitiveParameter] string $password): ?UserData
    {
        $user = User::query()->where('email', $email->value)->first();

        if (! $user instanceof User) {
            // Hash anyway so response time does not reveal whether the e-mail exists.
            $this->hasher->check($password, self::$dummyHash ??= $this->hasher->make('dummy-password'));

            return null;
        }

        if (! $this->hasher->check($password, $user->password)) {
            return null;
        }

        if ($this->hasher->needsRehash($user->password)) {
            $user->forceFill(['password' => $password])->save();
        }

        return EloquentUserRepository::toData($user);
    }
}
