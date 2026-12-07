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

function cityApiCreateShop(mixed $test, User $admin, string $domain): string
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

function cityApiCreateRegion(mixed $test, User $admin, string $shopId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function cityApiCreateCity(mixed $test, User $admin, string $regionId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/cities', [
            'region_id' => $regionId,
            'name' => $name,
            'sort_order' => 5,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function grantRegionScopedForCities(User $user, string $regionId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Regions, $action, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('creates a city with a localized name object under a region', function () {
    $admin = User::factory()->admin()->create();
    $shop = cityApiCreateShop($this, $admin, 'c.example.com');
    $region = cityApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/cities', [
            'region_id' => $region,
            'name' => ['uk' => 'Київ', 'en' => 'Kyiv'],
            'sort_order' => 3,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.region_id', $region)
        ->assertJsonPath('result.name.uk', 'Київ')
        ->assertJsonPath('result.name.en', 'Kyiv')
        ->assertJsonPath('result.sort_order', 3)
        ->assertJsonPath('result.id', fn ($id) => is_string($id) && strlen($id) === 26);
});

it('lists cities filtered by region', function () {
    $admin = User::factory()->admin()->create();
    $shop = cityApiCreateShop($this, $admin, 'c.example.com');
    $regionA = cityApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = cityApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    cityApiCreateCity($this, $admin, $regionA, ['uk' => 'A-1']);
    cityApiCreateCity($this, $admin, $regionA, ['uk' => 'A-2']);
    cityApiCreateCity($this, $admin, $regionB, ['uk' => 'B-1']);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/cities?region_id='.$regionA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 2);
});

it('updates and toggles a city', function () {
    $admin = User::factory()->admin()->create();
    $shop = cityApiCreateShop($this, $admin, 'c.example.com');
    $region = cityApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $city = cityApiCreateCity($this, $admin, $region, ['uk' => 'Старе']);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/cities/'.$city, [
            'name' => ['uk' => 'Нове', 'en' => 'New'],
            'sort_order' => 9,
        ])
        ->assertOk()
        ->assertJsonPath('result.name.uk', 'Нове')
        ->assertJsonPath('result.sort_order', 9);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/cities/'.$city.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);
});

it('cascades city deletion when its region is deleted', function () {
    $admin = User::factory()->admin()->create();
    $shop = cityApiCreateShop($this, $admin, 'c.example.com');
    $region = cityApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    cityApiCreateCity($this, $admin, $region, ['uk' => 'Child']);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/regions/'.$region)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/cities')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('honours a region-scoped grant for a non-admin listing cities', function () {
    $admin = User::factory()->admin()->create();
    $shop = cityApiCreateShop($this, $admin, 'c.example.com');
    $regionA = cityApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = cityApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $cityA = cityApiCreateCity($this, $admin, $regionA, ['uk' => 'A-1']);
    cityApiCreateCity($this, $admin, $regionB, ['uk' => 'B-1']);

    $user = User::factory()->create();
    grantRegionScopedForCities($user, $regionA, PermissionAction::View);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/cities/'.$cityA)
        ->assertOk()
        ->assertJsonPath('result.id', $cityA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/cities')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $cityA);
});
