<?php

namespace Domain\Auth\Contracts;

use Domain\Shared\ValueObjects\Email;
use Domain\User\Data\UserData;
use SensitiveParameter;

interface CredentialVerifier
{
    /**
     * Returns the user when the e-mail / password pair is valid, null otherwise.
     * Implementations must take about the same time whether or not the e-mail exists.
     */
    public function verify(Email $email, #[SensitiveParameter] string $password): ?UserData;
}
