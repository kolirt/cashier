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

function deliveryMethodApiCreateShop(mixed $test, User $admin, string $domain): string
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

function deliveryMethodApiCreateRegion(mixed $test, User $admin, string $shopId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function deliveryMethodApiCreateDeliveryMethod(mixed $test, User $admin, string $regionId, array $name, string $type = 'courier'): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/delivery-methods', [
            'region_id' => $regionId,
            'name' => $name,
            'type' => $type,
            'sort_order' => 5,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function deliveryMethodGrantRegionScoped(User $user, string $regionId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::DeliveryMethods, $action, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('creates a delivery method with a localized name object and type under a region', function () {
    $admin = User::factory()->admin()->create();
    $shop = deliveryMethodApiCreateShop($this, $admin, 'dm.example.com');
    $region = deliveryMethodApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/delivery-methods', [
            'region_id' => $region,
            'name' => ['uk' => 'Кур’єр', 'en' => 'Courier'],
            'type' => 'courier',
            'sort_order' => 3,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.region_id', $region)
        ->assertJsonPath('result.name.uk', 'Кур’єр')
        ->assertJsonPath('result.name.en', 'Courier')
        ->assertJsonPath('result.type', 'courier')
        ->assertJsonPath('result.sort_order', 3)
        ->assertJsonPath('result.id', fn ($id) => is_string($id) && strlen($id) === 26);
});

it('lists delivery methods filtered by region', function () {
    $admin = User::factory()->admin()->create();
    $shop = deliveryMethodApiCreateShop($this, $admin, 'dm.example.com');
    $regionA = deliveryMethodApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = deliveryMethodApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    deliveryMethodApiCreateDeliveryMethod($this, $admin, $regionA, ['uk' => 'A-1']);
    deliveryMethodApiCreateDeliveryMethod($this, $admin, $regionA, ['uk' => 'A-2'], 'pickup');
    deliveryMethodApiCreateDeliveryMethod($this, $admin, $regionB, ['uk' => 'B-1']);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/delivery-methods?region_id='.$regionA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 2);
});

it('updates, retypes and toggles a delivery method', function () {
    $admin = User::factory()->admin()->create();
    $shop = deliveryMethodApiCreateShop($this, $admin, 'dm.example.com');
    $region = deliveryMethodApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $deliveryMethod = deliveryMethodApiCreateDeliveryMethod($this, $admin, $region, ['uk' => 'Старе']);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/delivery-methods/'.$deliveryMethod, [
            'name' => ['uk' => 'Нове', 'en' => 'New'],
            'type' => 'pickup',
            'sort_order' => 9,
        ])
        ->assertOk()
        ->assertJsonPath('result.name.uk', 'Нове')
        ->assertJsonPath('result.type', 'pickup')
        ->assertJsonPath('result.sort_order', 9);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/delivery-methods/'.$deliveryMethod.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);
});

it('cascades delivery method deletion when its region is deleted', function () {
    $admin = User::factory()->admin()->create();
    $shop = deliveryMethodApiCreateShop($this, $admin, 'dm.example.com');
    $region = deliveryMethodApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    deliveryMethodApiCreateDeliveryMethod($this, $admin, $region, ['uk' => 'Child']);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/regions/'.$region)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/delivery-methods')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('honours a region-scoped grant for a non-admin listing delivery methods', function () {
    $admin = User::factory()->admin()->create();
    $shop = deliveryMethodApiCreateShop($this, $admin, 'dm.example.com');
    $regionA = deliveryMethodApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = deliveryMethodApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $deliveryMethodA = deliveryMethodApiCreateDeliveryMethod($this, $admin, $regionA, ['uk' => 'A-1']);
    deliveryMethodApiCreateDeliveryMethod($this, $admin, $regionB, ['uk' => 'B-1']);

    $user = User::factory()->create();
    deliveryMethodGrantRegionScoped($user, $regionA, PermissionAction::View);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/delivery-methods/'.$deliveryMethodA)
        ->assertOk()
        ->assertJsonPath('result.id', $deliveryMethodA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/delivery-methods')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $deliveryMethodA);
});
