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

function streetApiCreateShop(mixed $test, User $admin, string $domain): string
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

function streetApiCreateRegion(mixed $test, User $admin, string $shopId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function streetApiCreateCity(mixed $test, User $admin, string $regionId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/cities', [
            'region_id' => $regionId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function streetApiCreateStreet(mixed $test, User $admin, string $cityId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/streets', [
            'city_id' => $cityId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function streetGrantRegionScoped(User $user, string $regionId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Regions, $action, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('creates a street with a localized name object under a city', function () {
    $admin = User::factory()->admin()->create();
    $shop = streetApiCreateShop($this, $admin, 's.example.com');
    $region = streetApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $city = streetApiCreateCity($this, $admin, $region, ['uk' => 'Київ']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/streets', [
            'city_id' => $city,
            'name' => ['uk' => 'Хрещатик', 'en' => 'Khreshchatyk'],
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.city_id', $city)
        ->assertJsonPath('result.name.uk', 'Хрещатик')
        ->assertJsonPath('result.name.en', 'Khreshchatyk')
        ->assertJsonPath('result.id', fn ($id) => is_string($id) && strlen($id) === 26);
});

it('lists streets filtered by city', function () {
    $admin = User::factory()->admin()->create();
    $shop = streetApiCreateShop($this, $admin, 's.example.com');
    $region = streetApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $cityA = streetApiCreateCity($this, $admin, $region, ['uk' => 'A']);
    $cityB = streetApiCreateCity($this, $admin, $region, ['uk' => 'B']);
    streetApiCreateStreet($this, $admin, $cityA, ['uk' => 'A-1']);
    streetApiCreateStreet($this, $admin, $cityA, ['uk' => 'A-2']);
    streetApiCreateStreet($this, $admin, $cityB, ['uk' => 'B-1']);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/streets?city_id='.$cityA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 2);
});

it('updates and toggles a street', function () {
    $admin = User::factory()->admin()->create();
    $shop = streetApiCreateShop($this, $admin, 's.example.com');
    $region = streetApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $city = streetApiCreateCity($this, $admin, $region, ['uk' => 'Київ']);
    $street = streetApiCreateStreet($this, $admin, $city, ['uk' => 'Старе']);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/streets/'.$street, [
            'name' => ['uk' => 'Нове', 'en' => 'New'],
        ])
        ->assertOk()
        ->assertJsonPath('result.name.uk', 'Нове');

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/streets/'.$street.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);
});

it('cascades street deletion down the region → city chain', function () {
    $admin = User::factory()->admin()->create();
    $shop = streetApiCreateShop($this, $admin, 's.example.com');
    $region = streetApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $city = streetApiCreateCity($this, $admin, $region, ['uk' => 'Київ']);
    streetApiCreateStreet($this, $admin, $city, ['uk' => 'Child']);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/regions/'.$region)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/streets')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('honours a region-scoped grant for a non-admin listing streets', function () {
    $admin = User::factory()->admin()->create();
    $shop = streetApiCreateShop($this, $admin, 's.example.com');
    $regionA = streetApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = streetApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $cityA = streetApiCreateCity($this, $admin, $regionA, ['uk' => 'A-1']);
    $cityB = streetApiCreateCity($this, $admin, $regionB, ['uk' => 'B-1']);
    $streetA = streetApiCreateStreet($this, $admin, $cityA, ['uk' => 'A-street']);
    streetApiCreateStreet($this, $admin, $cityB, ['uk' => 'B-street']);

    $user = User::factory()->create();
    streetGrantRegionScoped($user, $regionA, PermissionAction::View);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/streets/'.$streetA)
        ->assertOk()
        ->assertJsonPath('result.id', $streetA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/streets')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $streetA);
});
