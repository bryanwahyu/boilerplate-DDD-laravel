<?php

namespace Infra\Shared\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

/**
 * Base for authenticatable models (users, admins...).
 *
 * Like BaseModel, all attributes are guarded: subclasses list $fillable.
 * Never make role / permission / verification columns fillable.
 *
 * @property int $id
 */
abstract class AuthModel extends Authenticatable implements OAuthenticatable
{
    use HasApiTokens, Notifiable;

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
