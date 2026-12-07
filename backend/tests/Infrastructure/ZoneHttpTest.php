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

function zoneApiCreateShop(mixed $test, User $admin, string $domain): string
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

function zoneApiCreateRegion(mixed $test, User $admin, string $shopId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function zoneApiCreateKitchen(mixed $test, User $admin, string $regionId, string $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/kitchens', [
            'region_id' => $regionId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function zoneApiCreateZone(mixed $test, User $admin, string $kitchenId, string $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/zones', [
            'kitchen_id' => $kitchenId,
            'name' => $name,
            'paths' => [[
                ['lat' => 50.45, 'lng' => 30.52],
                ['lat' => 50.46, 'lng' => 30.53],
                ['lat' => 50.44, 'lng' => 30.54],
            ]],
            'delivery_price' => 5000,
            'min_order_amount' => 20000,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function zoneGrantRegionScoped(User $user, string $regionId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Zones, $action, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('creates a zone with polygons stored and returned as json paths', function () {
    $admin = User::factory()->admin()->create();
    $shop = zoneApiCreateShop($this, $admin, 'z.example.com');
    $region = zoneApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $kitchen = zoneApiCreateKitchen($this, $admin, $region, 'Кухня №1');

    $paths = [[
        ['lat' => 50.45, 'lng' => 30.52],
        ['lat' => 50.46, 'lng' => 30.53],
        ['lat' => 50.44, 'lng' => 30.54],
    ]];

    $zone = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/zones', [
            'kitchen_id' => $kitchen,
            'name' => 'Зона Центр',
            'paths' => $paths,
            'delivery_price' => 5000,
            'min_order_amount' => 20000,
            'free_delivery_from' => 50000,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.kitchen_id', $kitchen)
        ->assertJsonPath('result.name', 'Зона Центр')
        ->assertJsonPath('result.paths.0.0.lat', 50.45)
        ->assertJsonPath('result.paths.0.0.lng', 30.52)
        ->assertJsonPath('result.delivery_price', 5000)
        ->assertJsonPath('result.min_order_amount', 20000)
        ->assertJsonPath('result.free_delivery_from', 50000)
        ->json('result.id');

    // The polygons survive a round trip through the JSON column.
    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/zones/'.$zone)
        ->assertOk()
        ->assertJsonPath('result.paths.0.2.lat', 50.44)
        ->assertJsonPath('result.paths.0.2.lng', 30.54);
});

it('stores and returns the zone polygon colour', function () {
    $admin = User::factory()->admin()->create();
    $shop = zoneApiCreateShop($this, $admin, 'z.example.com');
    $region = zoneApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $kitchen = zoneApiCreateKitchen($this, $admin, $region, 'Кухня');

    $zone = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/zones', [
            'kitchen_id' => $kitchen,
            'name' => 'Кольорова зона',
            'color' => '#FF8800',
            'paths' => [[
                ['lat' => 50.45, 'lng' => 30.52],
                ['lat' => 50.46, 'lng' => 30.53],
                ['lat' => 50.44, 'lng' => 30.54],
            ]],
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.color', '#FF8800')
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/zones/'.$zone)
        ->assertOk()
        ->assertJsonPath('result.color', '#FF8800');
});

it('defaults the zone colour to null when omitted', function () {
    $admin = User::factory()->admin()->create();
    $shop = zoneApiCreateShop($this, $admin, 'z.example.com');
    $region = zoneApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $kitchen = zoneApiCreateKitchen($this, $admin, $region, 'Кухня');
    $zone = zoneApiCreateZone($this, $admin, $kitchen, 'Без кольору');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/zones/'.$zone)
        ->assertOk()
        ->assertJsonPath('result.color', null);
});

it('updates the zone colour', function () {
    $admin = User::factory()->admin()->create();
    $shop = zoneApiCreateShop($this, $admin, 'z.example.com');
    $region = zoneApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $kitchen = zoneApiCreateKitchen($this, $admin, $region, 'Кухня');
    $zone = zoneApiCreateZone($this, $admin, $kitchen, 'Зона');

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/zones/'.$zone, [
            'name' => 'Зона',
            'color' => '#00aaff',
            'paths' => [[
                ['lat' => 50.45, 'lng' => 30.52],
                ['lat' => 50.46, 'lng' => 30.53],
                ['lat' => 50.44, 'lng' => 30.54],
            ]],
        ])
        ->assertOk()
        ->assertJsonPath('result.color', '#00aaff');
});

it('rejects an invalid zone colour format', function () {
    $admin = User::factory()->admin()->create();
    $shop = zoneApiCreateShop($this, $admin, 'z.example.com');
    $region = zoneApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $kitchen = zoneApiCreateKitchen($this, $admin, $region, 'Кухня');

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/zones', [
            'kitchen_id' => $kitchen,
            'name' => 'Погана зона',
            'color' => 'red',
            'paths' => [[
                ['lat' => 50.45, 'lng' => 30.52],
                ['lat' => 50.46, 'lng' => 30.53],
                ['lat' => 50.44, 'lng' => 30.54],
            ]],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('color');
});

it('lists zones filtered by kitchen', function () {
    $admin = User::factory()->admin()->create();
    $shop = zoneApiCreateShop($this, $admin, 'z.example.com');
    $region = zoneApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $kitchenA = zoneApiCreateKitchen($this, $admin, $region, 'A');
    $kitchenB = zoneApiCreateKitchen($this, $admin, $region, 'B');
    zoneApiCreateZone($this, $admin, $kitchenA, 'A-1');
    zoneApiCreateZone($this, $admin, $kitchenA, 'A-2');
    zoneApiCreateZone($this, $admin, $kitchenB, 'B-1');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/zones?kitchen_id='.$kitchenA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 2);
});

it('updates zone polygons and prices, then toggles it', function () {
    $admin = User::factory()->admin()->create();
    $shop = zoneApiCreateShop($this, $admin, 'z.example.com');
    $region = zoneApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $kitchen = zoneApiCreateKitchen($this, $admin, $region, 'Кухня');
    $zone = zoneApiCreateZone($this, $admin, $kitchen, 'Стара зона');

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/zones/'.$zone, [
            'name' => 'Нова зона',
            'paths' => [[
                ['lat' => 49.84, 'lng' => 24.03],
                ['lat' => 49.85, 'lng' => 24.04],
                ['lat' => 49.83, 'lng' => 24.05],
                ['lat' => 49.82, 'lng' => 24.02],
            ]],
            'delivery_price' => 7000,
            'min_order_amount' => 30000,
            'free_delivery_from' => 90000,
        ])
        ->assertOk()
        ->assertJsonPath('result.name', 'Нова зона')
        ->assertJsonPath('result.paths.0.3.lng', 24.02)
        ->assertJsonPath('result.delivery_price', 7000)
        ->assertJsonPath('result.free_delivery_from', 90000);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/zones/'.$zone.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);
});

it('rejects a zone polygon with fewer than three points', function () {
    $admin = User::factory()->admin()->create();
    $shop = zoneApiCreateShop($this, $admin, 'z.example.com');
    $region = zoneApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $kitchen = zoneApiCreateKitchen($this, $admin, $region, 'Кухня');

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/zones', [
            'kitchen_id' => $kitchen,
            'name' => 'Погана зона',
            'paths' => [[
                ['lat' => 50.45, 'lng' => 30.52],
                ['lat' => 50.46, 'lng' => 30.53],
            ]],
        ])
        ->assertStatus(422);
});

it('cascades zone deletion down the region → kitchen chain', function () {
    $admin = User::factory()->admin()->create();
    $shop = zoneApiCreateShop($this, $admin, 'z.example.com');
    $region = zoneApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $kitchen = zoneApiCreateKitchen($this, $admin, $region, 'Кухня');
    zoneApiCreateZone($this, $admin, $kitchen, 'Child');

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/regions/'.$region)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/zones')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('honours a region-scoped grant for a non-admin listing zones', function () {
    $admin = User::factory()->admin()->create();
    $shop = zoneApiCreateShop($this, $admin, 'z.example.com');
    $regionA = zoneApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = zoneApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $kitchenA = zoneApiCreateKitchen($this, $admin, $regionA, 'A');
    $kitchenB = zoneApiCreateKitchen($this, $admin, $regionB, 'B');
    $zoneA = zoneApiCreateZone($this, $admin, $kitchenA, 'A-zone');
    zoneApiCreateZone($this, $admin, $kitchenB, 'B-zone');

    $user = User::factory()->create();
    zoneGrantRegionScoped($user, $regionA, PermissionAction::View);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/zones/'.$zoneA)
        ->assertOk()
        ->assertJsonPath('result.id', $zoneA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/zones')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $zoneA);
});
