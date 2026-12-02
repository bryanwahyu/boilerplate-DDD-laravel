<?php

namespace Infra\User\Providers;

use Domain\User\Contracts\UserRepository;
use Illuminate\Support\ServiceProvider;
use Infra\User\Repositories\EloquentUserRepository;

final class UserServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        UserRepository::class => EloquentUserRepository::class,
    ];
}
