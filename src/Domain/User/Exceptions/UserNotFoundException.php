<?php

namespace Domain\User\Exceptions;

use Domain\Shared\Exceptions\DomainException;
use Domain\Shared\Exceptions\ErrorType;

final class UserNotFoundException extends DomainException
{
    public static function make(): self
    {
        return new self('User not found.');
    }

    public function type(): ErrorType
    {
        return ErrorType::NotFound;
    }
}
