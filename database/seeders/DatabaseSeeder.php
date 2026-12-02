<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Infra\User\Models\User;

class DatabaseSeeder extends Seeder
{
    /**
     * Local/demo data only. Never seed known credentials in production.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}
