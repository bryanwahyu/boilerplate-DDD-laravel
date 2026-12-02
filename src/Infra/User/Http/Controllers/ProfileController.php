<?php

namespace Infra\User\Http\Controllers;

use Domain\User\Actions\GetUserProfileAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Infra\Shared\Controllers\BaseController;

final class ProfileController extends BaseController
{
    public function show(Request $request, GetUserProfileAction $action): JsonResponse
    {
        $profile = $action->execute($this->authenticatedUser($request)->id);

        return $this->resolveForSuccessResponseWith('Profile retrieved.', $profile);
    }
}
