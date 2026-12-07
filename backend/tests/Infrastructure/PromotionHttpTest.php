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

function promotionApiCreateShop(mixed $test, User $admin, string $domain): string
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

function promotionApiCreateRegion(mixed $test, User $admin, string $shopId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function promotionApiCreateCategory(mixed $test, User $admin, string $regionId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/categories', [
            'region_id' => $regionId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function promotionApiCreatePromotion(mixed $test, User $admin, string $regionId, array $overrides = []): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/promotions', [
            'region_id' => $regionId,
            'name' => ['uk' => 'Акція'],
            'nth' => 3,
            'percent' => 50,
            ...$overrides,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function promotionGrantRegionScoped(User $user, string $regionId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Promo, $action, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('creates a promotion with categories, schedule and group key round-tripping', function () {
    $admin = User::factory()->admin()->create();
    $shop = promotionApiCreateShop($this, $admin, 'promo.example.com');
    $region = promotionApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $category = promotionApiCreateCategory($this, $admin, $region, ['uk' => 'Піца']);

    $schedule = [
        '1' => [['from' => '10:00', 'to' => '18:00']],
        '5' => [['from' => '12:00', 'to' => '23:00']],
    ];

    $promotionId = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/promotions', [
            'region_id' => $region,
            'name' => ['uk' => '3+1 Піца', 'en' => '3+1 Pizza'],
            'nth' => 4,
            'percent' => 100,
            'category_ids' => [$category],
            'schedule' => $schedule,
            'group_key' => 'pizza-group',
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.region_id', $region)
        ->assertJsonPath('result.name.uk', '3+1 Піца')
        ->assertJsonPath('result.name.en', '3+1 Pizza')
        ->assertJsonPath('result.nth', 4)
        ->assertJsonPath('result.percent', 100)
        ->assertJsonPath('result.category_ids.0', $category)
        ->assertJsonPath('result.schedule.1.0.from', '10:00')
        ->assertJsonPath('result.schedule.5.0.to', '23:00')
        ->assertJsonPath('result.group_key', 'pizza-group')
        ->assertJsonPath('result.is_active', true)
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/promotions/'.$promotionId)
        ->assertOk()
        ->assertJsonPath('result.name.uk', '3+1 Піца')
        ->assertJsonPath('result.category_ids.0', $category)
        ->assertJsonPath('result.group_key', 'pizza-group');
});

it('lists promotions filtered by region, shop and active status', function () {
    $admin = User::factory()->admin()->create();
    $shopA = promotionApiCreateShop($this, $admin, 'a.promo.example.com');
    $shopB = promotionApiCreateShop($this, $admin, 'b.promo.example.com');
    $regionA = promotionApiCreateRegion($this, $admin, $shopA, ['uk' => 'A']);
    $regionB = promotionApiCreateRegion($this, $admin, $shopB, ['uk' => 'B']);
    $promoA = promotionApiCreatePromotion($this, $admin, $regionA);
    promotionApiCreatePromotion($this, $admin, $regionB);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/promotions?region_id='.$regionA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $promoA);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/promotions?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $promoA);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/promotions/'.$promoA.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/promotions?region_id='.$regionA.'&is_active=0')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $promoA);
});

it('updates a promotion renaming, reconfiguring, re-syncing categories, schedule and group key', function () {
    $admin = User::factory()->admin()->create();
    $shop = promotionApiCreateShop($this, $admin, 'promo.example.com');
    $region = promotionApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $categoryOld = promotionApiCreateCategory($this, $admin, $region, ['uk' => 'Стара']);
    $categoryNew = promotionApiCreateCategory($this, $admin, $region, ['uk' => 'Нова']);
    $promotion = promotionApiCreatePromotion($this, $admin, $region, ['category_ids' => [$categoryOld]]);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/promotions/'.$promotion, [
            'name' => ['uk' => 'Оновлена акція'],
            'nth' => 2,
            'percent' => 20,
            'category_ids' => [$categoryNew],
            'schedule' => ['3' => [['from' => '09:00', 'to' => '17:00']]],
            'group_key' => 'new-group',
        ])
        ->assertOk()
        ->assertJsonPath('result.name.uk', 'Оновлена акція')
        ->assertJsonPath('result.nth', 2)
        ->assertJsonPath('result.percent', 20)
        ->assertJsonPath('result.category_ids.0', $categoryNew)
        ->assertJsonPath('result.schedule.3.0.from', '09:00')
        ->assertJsonPath('result.group_key', 'new-group');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/promotions/'.$promotion)
        ->assertOk()
        ->assertJsonPath('result.category_ids', [$categoryNew]);
});

it('deletes a promotion', function () {
    $admin = User::factory()->admin()->create();
    $shop = promotionApiCreateShop($this, $admin, 'promo.example.com');
    $region = promotionApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $promotion = promotionApiCreatePromotion($this, $admin, $region);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/promotions/'.$promotion)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/promotions/'.$promotion)
        ->assertNotFound();
});

it('cascades promotion deletion when the region is deleted', function () {
    $admin = User::factory()->admin()->create();
    $shop = promotionApiCreateShop($this, $admin, 'promo.example.com');
    $region = promotionApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    promotionApiCreatePromotion($this, $admin, $region);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/regions/'.$region)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/promotions')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('rejects a promotion with an empty name', function () {
    $admin = User::factory()->admin()->create();
    $shop = promotionApiCreateShop($this, $admin, 'promo.example.com');
    $region = promotionApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/promotions', [
            'region_id' => $region,
            'name' => [],
            'nth' => 3,
            'percent' => 50,
        ])
        ->assertStatus(422);
});

it('rejects a promotion with nth below 2', function () {
    $admin = User::factory()->admin()->create();
    $shop = promotionApiCreateShop($this, $admin, 'promo.example.com');
    $region = promotionApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/promotions', [
            'region_id' => $region,
            'name' => ['uk' => 'Акція'],
            'nth' => 1,
            'percent' => 50,
        ])
        ->assertStatus(422);
});

it('rejects a promotion with percent above 100', function () {
    $admin = User::factory()->admin()->create();
    $shop = promotionApiCreateShop($this, $admin, 'promo.example.com');
    $region = promotionApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/promotions', [
            'region_id' => $region,
            'name' => ['uk' => 'Акція'],
            'nth' => 3,
            'percent' => 101,
        ])
        ->assertStatus(422);
});

it('returns 404 for a nonexistent category id on promotion create', function () {
    $admin = User::factory()->admin()->create();
    $shop = promotionApiCreateShop($this, $admin, 'promo.example.com');
    $region = promotionApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/promotions', [
            'region_id' => $region,
            'name' => ['uk' => 'Акція'],
            'nth' => 3,
            'percent' => 50,
            'category_ids' => ['01ARZ3NDEKTSV4RRFFQ69G5FAV'],
        ])
        ->assertNotFound();
});

it('forbids a promotion referencing a category from a foreign region', function () {
    $admin = User::factory()->admin()->create();
    $shop = promotionApiCreateShop($this, $admin, 'promo.example.com');
    $regionA = promotionApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = promotionApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $foreignCategory = promotionApiCreateCategory($this, $admin, $regionB, ['uk' => 'Чужа']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/promotions', [
            'region_id' => $regionA,
            'name' => ['uk' => 'Акція'],
            'nth' => 3,
            'percent' => 50,
            'category_ids' => [$foreignCategory],
        ])
        ->assertStatus(422);
});

it('honours a region-scoped grant for a non-admin listing promotions', function () {
    $admin = User::factory()->admin()->create();
    $shop = promotionApiCreateShop($this, $admin, 'promo.example.com');
    $regionA = promotionApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = promotionApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $promoA = promotionApiCreatePromotion($this, $admin, $regionA);
    promotionApiCreatePromotion($this, $admin, $regionB);

    $user = User::factory()->create();
    promotionGrantRegionScoped($user, $regionA, PermissionAction::View);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/promotions/'.$promoA)
        ->assertOk()
        ->assertJsonPath('result.id', $promoA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/promotions')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $promoA);
});
