<?php

namespace Domain\User\Actions;

use Domain\User\Contracts\UserRepository;
use Domain\User\Data\UserData;
use Domain\User\Exceptions\UserNotFoundException;

final readonly class GetUserProfileAction
{
    public function __construct(private UserRepository $users) {}

    /**
     * @throws UserNotFoundException
     */
    public function execute(int $userId): UserData
    {
        return $this->users->findById($userId) ?? throw UserNotFoundException::make();
    }
}
