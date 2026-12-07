<?php

declare(strict_types=1);

use App\Application\Interfaces\Repositories\Grant\CrmUserGrantRepositoryInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\Grant\Grant;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Domain\UserManagement\Permissions\ScopeType;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Shared\ValueObjects\Ulid;

function ulidOf(User $user): string
{
    return Ulid::fromBinary($user->getKey())->getValueAsString();
}

function grantUsersView(User $user): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Users, PermissionAction::View, ScopeType::All, null),
    ]);
}

it('lists users for the main admin with pagination meta', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->count(3)->create();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/users')
        ->assertOk()
        ->assertJson(['ok' => true])
        ->assertJsonPath('result.meta.total', 4)
        ->assertJsonPath('result.items', fn ($items) => is_array($items) && count($items) === 4);
});

it('creates a crm user and returns a ulid string id', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/users', [
            'name' => 'New Manager',
            'email' => 'manager@cashier.test',
            'password' => 'secret-password',
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.email', 'manager@cashier.test')
        ->assertJsonPath('result.is_admin', false)
        ->assertJsonPath('result.is_active', true)
        ->assertJsonPath('result.id', fn ($id) => is_string($id) && strlen($id) === 26);

    $this->assertDatabaseHas('users', ['email' => 'manager@cashier.test', 'is_admin' => false]);
});

it('shows and updates a crm user including the password', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create(['email' => 'old@cashier.test']);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/users/'.ulidOf($target))
        ->assertOk()
        ->assertJsonPath('result.email', 'old@cashier.test')
        ->assertJsonPath('result.id', ulidOf($target));

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/users/'.ulidOf($target), [
            'name' => 'Renamed',
            'email' => 'new@cashier.test',
            'password' => 'brand-new-pass',
        ])
        ->assertOk()
        ->assertJsonPath('result.name', 'Renamed')
        ->assertJsonPath('result.email', 'new@cashier.test');

    $this->assertDatabaseHas('users', ['id' => $target->getKey(), 'email' => 'new@cashier.test']);
});

it('toggles a user active flag', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/users/'.ulidOf($target).'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);
});

it('forbids deleting yourself', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/users/'.ulidOf($admin))
        ->assertStatus(400)
        ->assertJson(['ok' => false]);

    $this->assertDatabaseHas('users', ['id' => $admin->getKey()]);
});

it('deletes another user', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/users/'.ulidOf($target))
        ->assertOk();

    $this->assertDatabaseMissing('users', ['id' => $target->getKey()]);
});

it('denies the users list to a non-admin without a users grant', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/users')
        ->assertStatus(403)
        ->assertJson(['ok' => false, 'error_code' => 403]);
});

it('allows the users list to a non-admin holding a users.view grant', function () {
    $user = User::factory()->create();
    grantUsersView($user);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/users')
        ->assertOk();
});

it('returns the permission registry', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/permissions')
        ->assertOk()
        ->assertJsonPath('result.scopes', ['all', 'shop', 'region'])
        ->assertJsonPath('result.sections', fn ($sections) => is_array($sections) && count($sections) === 16);
});

it('replaces and reads back a user grants matrix', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();
    $shopA = Ulid::generate()->getValueAsString();

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/users/'.ulidOf($target).'/grants', [
            'grants' => [
                ['section' => 'catalog', 'action' => 'view', 'scope' => 'shops', 'ids' => [$shopA]],
                ['section' => 'users', 'action' => 'view', 'scope' => 'all'],
            ],
        ])
        ->assertOk();

    $this->assertDatabaseHas('crm_user_grants', [
        'user_id' => $target->getKey(),
        'section' => 'catalog',
        'action' => 'view',
        'scope_type' => 'shop',
        'scope_id' => Ulid::fromString($shopA)->getValueAsBinary(),
    ]);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/users/'.ulidOf($target).'/grants')
        ->assertOk()
        ->assertJsonPath('result.grants', function ($grants) use ($shopA) {
            $catalog = collect($grants)->firstWhere('section', 'catalog');

            return is_array($grants)
                && $catalog['scope'] === 'shops'
                && $catalog['ids'] === [$shopA];
        });
});

it('rejects a grant whose action is invalid for its section', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/users/'.ulidOf($target).'/grants', [
            'grants' => [
                ['section' => 'call-center', 'action' => 'delete', 'scope' => 'all'],
            ],
        ])
        ->assertStatus(422);
});

it('exposes a ulid string id, is_admin and grants on the me endpoint', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/auth/me')
        ->assertOk()
        ->assertJsonPath('result.id', ulidOf($admin))
        ->assertJsonPath('result.is_admin', true)
        ->assertJsonPath('result.grants', fn ($grants) => is_array($grants));
});
