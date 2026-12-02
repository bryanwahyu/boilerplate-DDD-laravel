<?php

use App\Providers\AppServiceProvider;
use Infra\Auth\Providers\AuthServiceProvider;
use Infra\User\Providers\UserServiceProvider;

return [
    AppServiceProvider::class,
    UserServiceProvider::class,
    AuthServiceProvider::class,
];
