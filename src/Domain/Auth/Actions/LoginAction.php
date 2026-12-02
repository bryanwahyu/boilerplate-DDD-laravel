<?php

namespace Domain\Auth\Actions;

use Domain\Auth\Contracts\CredentialVerifier;
use Domain\Auth\Contracts\TokenIssuer;
use Domain\Auth\Data\AuthTokenData;
use Domain\Auth\Data\LoginData;
use Domain\Auth\Exceptions\InvalidCredentialsException;

final readonly class LoginAction
{
    public function __construct(
        private CredentialVerifier $credentials,
        private TokenIssuer $tokens,
    ) {}

    /**
     * @throws InvalidCredentialsException
     */
    public function execute(LoginData $data): AuthTokenData
    {
        $user = $this->credentials->verify($data->email, $data->password)
            ?? throw InvalidCredentialsException::make();

        return $this->tokens->issue($user, $data->deviceName);
    }
}
