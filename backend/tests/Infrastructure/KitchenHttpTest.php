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

function kitchenApiCreateShop(mixed $test, User $admin, string $domain): string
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

function kitchenApiCreateRegion(mixed $test, User $admin, string $shopId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function kitchenApiCreateKitchen(mixed $test, User $admin, string $regionId, string $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/kitchens', [
            'region_id' => $regionId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function kitchenGrantRegionScoped(User $user, string $regionId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Kitchens, $action, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('creates a kitchen with frontpad ids and coordinates under a region', function () {
    $admin = User::factory()->admin()->create();
    $shop = kitchenApiCreateShop($this, $admin, 'k.example.com');
    $region = kitchenApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/kitchens', [
            'region_id' => $region,
            'name' => 'Кухня на Хрещатику',
            'frontpad_affiliate' => 101,
            'frontpad_point' => 202,
            'address' => 'вул. Хрещатик, 1',
            'lat' => 50.4501,
            'lon' => 30.5234,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.region_id', $region)
        ->assertJsonPath('result.name', 'Кухня на Хрещатику')
        ->assertJsonPath('result.frontpad_affiliate', 101)
        ->assertJsonPath('result.frontpad_point', 202)
        ->assertJsonPath('result.address', 'вул. Хрещатик, 1')
        ->assertJsonPath('result.coordinates.lat', 50.4501)
        ->assertJsonPath('result.coordinates.lon', 30.5234)
        ->assertJsonPath('result.is_active', true)
        ->assertJsonPath('result.id', fn ($id) => is_string($id) && strlen($id) === 26);
});

it('lists kitchens filtered by region', function () {
    $admin = User::factory()->admin()->create();
    $shop = kitchenApiCreateShop($this, $admin, 'k.example.com');
    $regionA = kitchenApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = kitchenApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    kitchenApiCreateKitchen($this, $admin, $regionA, 'A-1');
    kitchenApiCreateKitchen($this, $admin, $regionA, 'A-2');
    kitchenApiCreateKitchen($this, $admin, $regionB, 'B-1');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/kitchens?region_id='.$regionA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 2);
});

it('updates and toggles a kitchen', function () {
    $admin = User::factory()->admin()->create();
    $shop = kitchenApiCreateShop($this, $admin, 'k.example.com');
    $region = kitchenApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $kitchen = kitchenApiCreateKitchen($this, $admin, $region, 'Стара кухня');

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/kitchens/'.$kitchen, [
            'name' => 'Нова кухня',
            'frontpad_affiliate' => 303,
            'address' => 'вул. Нова, 2',
            'lat' => 49.8397,
            'lon' => 24.0297,
        ])
        ->assertOk()
        ->assertJsonPath('result.name', 'Нова кухня')
        ->assertJsonPath('result.frontpad_affiliate', 303)
        ->assertJsonPath('result.frontpad_point', null)
        ->assertJsonPath('result.address', 'вул. Нова, 2')
        ->assertJsonPath('result.coordinates.lat', 49.8397)
        ->assertJsonPath('result.coordinates.lon', 24.0297);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/kitchens/'.$kitchen.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);
});

it('cascades kitchen deletion when its region is deleted', function () {
    $admin = User::factory()->admin()->create();
    $shop = kitchenApiCreateShop($this, $admin, 'k.example.com');
    $region = kitchenApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    kitchenApiCreateKitchen($this, $admin, $region, 'Child');

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/regions/'.$region)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/kitchens')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('honours a region-scoped grant for a non-admin listing kitchens', function () {
    $admin = User::factory()->admin()->create();
    $shop = kitchenApiCreateShop($this, $admin, 'k.example.com');
    $regionA = kitchenApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = kitchenApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $kitchenA = kitchenApiCreateKitchen($this, $admin, $regionA, 'A-1');
    kitchenApiCreateKitchen($this, $admin, $regionB, 'B-1');

    $user = User::factory()->create();
    kitchenGrantRegionScoped($user, $regionA, PermissionAction::View);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/kitchens/'.$kitchenA)
        ->assertOk()
        ->assertJsonPath('result.id', $kitchenA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/kitchens')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $kitchenA);
});

it('stores and updates the glovo store id of a kitchen', function () {
    $admin = User::factory()->admin()->create();
    $shop = kitchenApiCreateShop($this, $admin, 'gk.example.com');
    $region = kitchenApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $kitchen = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/kitchens', [
            'region_id' => $region,
            'name' => 'Glovo кухня',
            'glovo_store_id' => 'glv-store-123',
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.glovo_store_id', 'glv-store-123')
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/kitchens/'.$kitchen)
        ->assertOk()
        ->assertJsonPath('result.glovo_store_id', 'glv-store-123');

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/kitchens/'.$kitchen, [
            'name' => 'Glovo кухня',
            'glovo_store_id' => 'glv-store-456',
        ])
        ->assertOk()
        ->assertJsonPath('result.glovo_store_id', 'glv-store-456');

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/kitchens/'.$kitchen, [
            'name' => 'Glovo кухня',
            'glovo_store_id' => null,
        ])
        ->assertOk()
        ->assertJsonPath('result.glovo_store_id', null);
});
