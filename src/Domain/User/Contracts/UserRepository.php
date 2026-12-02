<?php

namespace Domain\User\Contracts;

use Domain\User\Data\UserData;

interface UserRepository
{
    public function findById(int $id): ?UserData;
}
