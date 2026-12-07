<?php

declare(strict_types=1);

use App\Domain\UserManagement\Permissions\PermissionRegistry;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Support\Facades\DB;

it('syncs the in-code registry into the crm_permissions table', function () {
    $this->artisan('crm:sync-permissions')->assertSuccessful();

    expect(DB::table('crm_permissions')->count())->toBe(count(PermissionRegistry::all()));

    $this->assertDatabaseHas('crm_permissions', ['section' => 'catalog', 'action' => 'view']);
    $this->assertDatabaseHas('crm_permissions', ['section' => 'call-center', 'action' => 'use']);
});

it('is idempotent and prunes stale permissions', function () {
    DB::table('crm_permissions')->insert([
        'id' => Ulid::generate()->getValueAsBinary(),
        'section' => 'legacy',
        'action' => 'view',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->artisan('crm:sync-permissions')->assertSuccessful();
    $this->artisan('crm:sync-permissions')->assertSuccessful();

    expect(DB::table('crm_permissions')->count())->toBe(count(PermissionRegistry::all()));
    $this->assertDatabaseMissing('crm_permissions', ['section' => 'legacy']);
});
