<?php

namespace Domain\Shared\Exceptions;

use RuntimeException;

/**
 * Base for business-rule failures. The message is safe to show to API clients.
 */
abstract class DomainException extends RuntimeException
{
    public function type(): ErrorType
    {
        return ErrorType::Invalid;
    }
}
