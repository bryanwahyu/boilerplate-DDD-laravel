<?php

namespace Domain\Shared\Exceptions;

/**
 * What kind of failure a domain exception is. The domain says what went
 * wrong; the HTTP layer decides which status code that becomes.
 */
enum ErrorType
{
    case Invalid;
    case NotFound;
    case Unauthenticated;
    case Forbidden;
    case Conflict;
}
