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

function crmUlid(User $user): string
{
    return Ulid::fromBinary($user->getKey())->getValueAsString();
}

/**
 * @param  list<array{0: PermissionSection, 1: PermissionAction}>  $pairs
 */
function grantShopScope(User $user, string $shopId, array $pairs): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    $grants = array_map(
        fn (array $pair) => Grant::create($id, $pair[0], $pair[1], ScopeType::Shop, Ulid::fromString($shopId)),
        $pairs,
    );

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, $grants);
}

function createShop(mixed $test, User $admin, string $domain, array $overrides = []): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/shops', array_merge([
            'name' => 'Shop '.$domain,
            'type' => 'web',
            'domain' => $domain,
            'languages' => ['uk', 'en'],
            'auth_methods' => ['phone_otp'],
        ], $overrides))
        ->assertStatus(201)
        ->json('result.id');
}

it('creates a shop and derives the api domain', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/shops', [
            'name' => 'Pizza Web',
            'type' => 'web',
            'domain' => 'pizza.example.com',
            'languages' => ['uk', 'en'],
            'auth_methods' => ['phone_otp', 'google'],
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.type', 'web')
        ->assertJsonPath('result.default_language', 'uk')
        ->assertJsonPath('result.api_domain', 'api.pizza.example.com')
        ->assertJsonPath('result.auth_methods', ['phone_otp', 'google'])
        ->assertJsonPath('result.id', fn ($id) => is_string($id) && strlen($id) === 26);

    $this->assertDatabaseHas('shops', ['domain' => 'pizza.example.com']);
});

it('rejects a duplicate domain', function () {
    $admin = User::factory()->admin()->create();
    createShop($this, $admin, 'dup.example.com');

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/shops', [
            'name' => 'Another',
            'type' => 'web',
            'domain' => 'dup.example.com',
            'languages' => ['uk'],
        ])
        ->assertStatus(422);
});

it('lists, updates and toggles a shop for the admin', function () {
    $admin = User::factory()->admin()->create();
    $shopA = createShop($this, $admin, 'a.example.com');
    createShop($this, $admin, 'b.example.com');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/shops')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 2);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/shops/'.$shopA, [
            'name' => 'Renamed',
            'type' => 'web',
            'domain' => 'a2.example.com',
            'languages' => ['en', 'uk'],
            'auth_methods' => ['email_password'],
        ])
        ->assertOk()
        ->assertJsonPath('result.type', 'web')
        ->assertJsonPath('result.default_language', 'en')
        ->assertJsonPath('result.domain', 'a2.example.com');

    // Switching to glovo drops the storefront settings entirely.
    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/shops/'.$shopA, [
            'name' => 'Renamed',
            'type' => 'glovo',
        ])
        ->assertOk()
        ->assertJsonPath('result.type', 'glovo')
        ->assertJsonPath('result.domain', null)
        ->assertJsonPath('result.api_domain', null)
        ->assertJsonPath('result.auth_methods', [])
        ->assertJsonPath('result.default_language', 'uk');

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/shops/'.$shopA.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);
});

it('deletes a shop', function () {
    $admin = User::factory()->admin()->create();
    $shopB = createShop($this, $admin, 'del.example.com');

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/shops/'.$shopB)
        ->assertOk();

    $this->assertDatabaseMissing('shops', ['domain' => 'del.example.com']);
});

it('denies the shops list to a non-admin without any shop grant', function () {
    $admin = User::factory()->admin()->create();
    createShop($this, $admin, 'x.example.com');
    $user = User::factory()->create();

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/shops')
        ->assertStatus(403);
});

it('scopes the list to the granted shop and forbids the others', function () {
    $admin = User::factory()->admin()->create();
    $shopA = createShop($this, $admin, 'a.example.com');
    $shopB = createShop($this, $admin, 'b.example.com');

    $user = User::factory()->create();
    grantShopScope($user, $shopA, [
        [PermissionSection::Shops, PermissionAction::View],
        [PermissionSection::Shops, PermissionAction::Update],
    ]);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/shops')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $shopA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/shops/'.$shopA)
        ->assertOk();

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/shops/'.$shopB)
        ->assertStatus(403);
});

it('creates a glovo shop without a domain and auth methods', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/shops', [
            'name' => 'Glovo Point',
            'type' => 'glovo',
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.type', 'glovo')
        ->assertJsonPath('result.domain', null)
        ->assertJsonPath('result.api_domain', null)
        ->assertJsonPath('result.auth_methods', [])
        ->assertJsonPath('result.languages', ['uk'])
        ->assertJsonPath('result.default_language', 'uk');
});

it('rejects a domain and auth methods for a glovo shop', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/shops', [
            'name' => 'Glovo Point',
            'type' => 'glovo',
            'domain' => 'glovo.example.com',
            'auth_methods' => ['phone_otp'],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['domain', 'auth_methods']);
});

it('accepts explicit languages for a glovo shop', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/shops', [
            'name' => 'Glovo Point',
            'type' => 'glovo',
            'languages' => ['en', 'uk'],
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.languages', ['en', 'uk'])
        ->assertJsonPath('result.default_language', 'en');
});

it('still requires a domain for a web shop (regression)', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/shops', [
            'name' => 'Web Shop',
            'type' => 'web',
            'languages' => ['uk'],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('domain');
});
