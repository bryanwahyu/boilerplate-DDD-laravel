<?php

namespace Infra\Shared\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Base for domain models.
 *
 * Every attribute is guarded by default: each model must list its own
 * $fillable, so new columns (role, is_admin, balance...) are never
 * mass-assignable by accident.
 */
abstract class BaseModel extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
