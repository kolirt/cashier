<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Seeders;

use App\Infrastructure\Persistence\Eloquent\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Model events must stay enabled here — ModelWithUlid generates the
     * binary ULID primary key in its `creating` hook.
     */
    public function run(): void
    {
        // Local CRM admin — the main administrator (bypasses permission checks).
        User::query()->updateOrCreate(
            ['email' => 'admin@cashier.test'],
            [
                'name' => 'Admin',
                'password' => 'password',
                'is_admin' => true,
                'is_active' => true,
            ],
        );

        $this->command?->call('crm:sync-permissions');
    }
}
