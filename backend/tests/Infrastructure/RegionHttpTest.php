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

function apiCreateShop(mixed $test, User $admin, string $domain): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/shops', [
            'name' => 'Shop '.$domain,
            'type' => 'web',
            'domain' => $domain,
            'languages' => ['uk', 'en'],
            'auth_methods' => ['phone_otp'],
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function apiCreateRegion(mixed $test, User $admin, string $shopId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => $name,
            'is_active' => true,
            'sort_order' => 5,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function grantRegionScoped(User $user, string $regionId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Regions, $action, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('creates a region with a localized name object', function () {
    $admin = User::factory()->admin()->create();
    $shop = apiCreateShop($this, $admin, 'r.example.com');

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shop,
            'name' => ['uk' => 'Центр', 'en' => 'Center'],
            'sort_order' => 3,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.shop_id', $shop)
        ->assertJsonPath('result.name.uk', 'Центр')
        ->assertJsonPath('result.name.en', 'Center')
        ->assertJsonPath('result.sort_order', 3)
        ->assertJsonPath('result.id', fn ($id) => is_string($id) && strlen($id) === 26);
});

it('lists regions filtered by shop', function () {
    $admin = User::factory()->admin()->create();
    $shopA = apiCreateShop($this, $admin, 'a.example.com');
    $shopB = apiCreateShop($this, $admin, 'b.example.com');
    apiCreateRegion($this, $admin, $shopA, ['uk' => 'A-1']);
    apiCreateRegion($this, $admin, $shopA, ['uk' => 'A-2']);
    apiCreateRegion($this, $admin, $shopB, ['uk' => 'B-1']);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/regions?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 2);
});

it('updates and toggles a region', function () {
    $admin = User::factory()->admin()->create();
    $shop = apiCreateShop($this, $admin, 'r.example.com');
    $region = apiCreateRegion($this, $admin, $shop, ['uk' => 'Старе']);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/regions/'.$region, [
            'name' => ['uk' => 'Нове', 'en' => 'New'],
            'sort_order' => 9,
        ])
        ->assertOk()
        ->assertJsonPath('result.name.uk', 'Нове')
        ->assertJsonPath('result.sort_order', 9);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions/'.$region.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);
});

it('deletes a region', function () {
    $admin = User::factory()->admin()->create();
    $shop = apiCreateShop($this, $admin, 'r.example.com');
    $region = apiCreateRegion($this, $admin, $shop, ['uk' => 'Del']);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/regions/'.$region)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/regions/'.$region)
        ->assertStatus(404);
});

it('cascades region deletion when its shop is deleted', function () {
    $admin = User::factory()->admin()->create();
    $shop = apiCreateShop($this, $admin, 'r.example.com');
    apiCreateRegion($this, $admin, $shop, ['uk' => 'Child']);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/shops/'.$shop)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/regions')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('honours a region-scoped grant for a non-admin', function () {
    $admin = User::factory()->admin()->create();
    $shop = apiCreateShop($this, $admin, 'r.example.com');
    $regionA = apiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = apiCreateRegion($this, $admin, $shop, ['uk' => 'B']);

    $user = User::factory()->create();
    grantRegionScoped($user, $regionA, PermissionAction::View);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/regions/'.$regionA)
        ->assertOk()
        ->assertJsonPath('result.id', $regionA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/regions/'.$regionB)
        ->assertStatus(403);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/regions')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $regionA);
});
