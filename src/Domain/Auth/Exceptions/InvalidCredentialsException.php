<?php

namespace Domain\Auth\Exceptions;

use Domain\Shared\Exceptions\DomainException;
use Domain\Shared\Exceptions\ErrorType;

/**
 * One message for "unknown e-mail" and "wrong password", so the API does not
 * reveal which accounts exist.
 */
final class InvalidCredentialsException extends DomainException
{
    public static function make(): self
    {
        return new self('These credentials do not match our records.');
    }

    public function type(): ErrorType
    {
        return ErrorType::Unauthenticated;
    }
}
