<?php

namespace Infra\User\Repositories;

use Domain\Shared\ValueObjects\Email;
use Domain\User\Contracts\UserRepository;
use Domain\User\Data\UserData;
use Infra\User\Models\User;

final class EloquentUserRepository implements UserRepository
{
    public function findById(int $id): ?UserData
    {
        $user = User::query()->find($id);

        return $user instanceof User ? self::toData($user) : null;
    }

    /**
     * The only place an Eloquent User becomes a domain DTO.
     */
    public static function toData(User $user): UserData
    {
        return new UserData(
            id: $user->id,
            name: $user->name,
            email: new Email($user->email),
            emailVerifiedAt: $user->email_verified_at?->toDateTimeImmutable(),
            createdAt: ($user->created_at ?? now())->toDateTimeImmutable(),
        );
    }
}
