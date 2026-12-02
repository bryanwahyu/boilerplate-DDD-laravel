<?php

namespace Infra\Shared\Controllers;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Infra\Shared\Concerns\InteractsWithResponse;
use Infra\Shared\Models\AuthModel;

abstract class BaseController extends Controller
{
    use AuthorizesRequests, InteractsWithResponse, ValidatesRequests;

    /**
     * The authenticated user, typed. Throws 401 if the route forgot its auth middleware.
     *
     * @throws AuthenticationException
     */
    protected function authenticatedUser(Request $request): AuthModel
    {
        $user = $request->user();

        if (! $user instanceof AuthModel) {
            throw new AuthenticationException;
        }

        return $user;
    }
}
