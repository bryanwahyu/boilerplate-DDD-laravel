<?php

namespace Infra\Auth\Http\Controllers;

use Domain\Auth\Actions\LoginAction;
use Domain\Auth\Actions\LogoutAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Infra\Auth\Http\Requests\LoginRequest;
use Infra\Shared\Controllers\BaseController;
use Infra\Shared\Enums\HttpStatus;
use Laravel\Passport\AccessToken;

final class AuthController extends BaseController
{
    public function login(LoginRequest $request, LoginAction $action): JsonResponse
    {
        $token = $action->execute($request->toData());

        return $this->resolveForSuccessResponseWith('Logged in.', $token, HttpStatus::Created);
    }

    public function logout(Request $request, LogoutAction $action): JsonResponse
    {
        $token = $this->authenticatedUser($request)->currentAccessToken();

        if ($token instanceof AccessToken) {
            $action->execute($token->oauth_access_token_id);
        }

        return $this->resolveForSuccessResponseWith('Logged out.');
    }
}
