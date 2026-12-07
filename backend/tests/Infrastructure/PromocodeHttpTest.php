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

function promocodeApiCreateShop(mixed $test, User $admin, string $domain): string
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

function promocodeApiCreateRegion(mixed $test, User $admin, string $shopId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function promocodeApiCreateCategory(mixed $test, User $admin, string $regionId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/categories', [
            'region_id' => $regionId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function promocodeApiCreateProduct(mixed $test, User $admin, string $regionId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/products', [
            'region_id' => $regionId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function promocodeApiCreatePromocode(mixed $test, User $admin, string $regionId, array $overrides = []): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/promocodes', [
            'region_id' => $regionId,
            'code' => 'CODE-'.str()->random(8),
            'type' => 'order_discount',
            'percent' => 10,
            ...$overrides,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function promocodeGrantRegionScoped(User $user, string $regionId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Promo, $action, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('creates a promocode with all fields round-tripping and used at zero', function () {
    $admin = User::factory()->admin()->create();
    $shop = promocodeApiCreateShop($this, $admin, 'promocode.example.com');
    $region = promocodeApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $category = promocodeApiCreateCategory($this, $admin, $region, ['uk' => 'Піца']);
    $product = promocodeApiCreateProduct($this, $admin, $region, ['uk' => 'Маргарита']);

    $promocodeId = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/promocodes', [
            'region_id' => $region,
            'code' => 'SUMMER2026',
            'type' => 'order_discount',
            'percent' => 20,
            'can_used_with_promotions' => true,
            'is_used_once' => true,
            'is_personal' => true,
            'first_order_only' => true,
            'min_order_amount' => 100,
            'max_discount' => 500,
            'limit' => 10,
            'started_at' => '2026-01-01T00:00:00+00:00',
            'expired_at' => '2026-02-01T00:00:00+00:00',
            'product_ids' => [$product],
            'category_ids' => [$category],
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.region_id', $region)
        ->assertJsonPath('result.code', 'SUMMER2026')
        ->assertJsonPath('result.type', 'order_discount')
        ->assertJsonPath('result.percent', 20)
        ->assertJsonPath('result.amount', null)
        ->assertJsonPath('result.can_used_with_promotions', true)
        ->assertJsonPath('result.is_used_once', true)
        ->assertJsonPath('result.is_personal', true)
        ->assertJsonPath('result.first_order_only', true)
        ->assertJsonPath('result.min_order_amount', 100)
        ->assertJsonPath('result.max_discount', 500)
        ->assertJsonPath('result.used', 0)
        ->assertJsonPath('result.limit', 10)
        ->assertJsonPath('result.product_ids.0', $product)
        ->assertJsonPath('result.category_ids.0', $category)
        ->assertJsonPath('result.is_active', true)
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/promocodes/'.$promocodeId)
        ->assertOk()
        ->assertJsonPath('result.code', 'SUMMER2026')
        ->assertJsonPath('result.used', 0)
        ->assertJsonPath('result.product_ids.0', $product)
        ->assertJsonPath('result.category_ids.0', $category);
});

it('rejects a promocode carrying both percent and amount', function () {
    $admin = User::factory()->admin()->create();
    $shop = promocodeApiCreateShop($this, $admin, 'promocode.example.com');
    $region = promocodeApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/promocodes', [
            'region_id' => $region,
            'code' => 'BADCODE',
            'type' => 'order_discount',
            'percent' => 10,
            'amount' => 100,
        ])
        ->assertStatus(400);
});

it('rejects a promocode with a duplicate code in the same region', function () {
    $admin = User::factory()->admin()->create();
    $shop = promocodeApiCreateShop($this, $admin, 'promocode.example.com');
    $region = promocodeApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    promocodeApiCreatePromocode($this, $admin, $region, ['code' => 'DUPLICATE']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/promocodes', [
            'region_id' => $region,
            'code' => 'DUPLICATE',
            'type' => 'order_discount',
            'percent' => 10,
        ])
        ->assertStatus(422);
});

it('returns 404 for a nonexistent product id on promocode create', function () {
    $admin = User::factory()->admin()->create();
    $shop = promocodeApiCreateShop($this, $admin, 'promocode.example.com');
    $region = promocodeApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/promocodes', [
            'region_id' => $region,
            'code' => 'NOPRODUCT',
            'type' => 'order_discount',
            'percent' => 10,
            'product_ids' => ['01ARZ3NDEKTSV4RRFFQ69G5FAV'],
        ])
        ->assertNotFound();
});

it('forbids a promocode referencing a product or category from a foreign region', function () {
    $admin = User::factory()->admin()->create();
    $shop = promocodeApiCreateShop($this, $admin, 'promocode.example.com');
    $regionA = promocodeApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = promocodeApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $foreignProduct = promocodeApiCreateProduct($this, $admin, $regionB, ['uk' => 'Чужий']);
    $foreignCategory = promocodeApiCreateCategory($this, $admin, $regionB, ['uk' => 'Чужа']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/promocodes', [
            'region_id' => $regionA,
            'code' => 'FOREIGNPRODUCT',
            'type' => 'order_discount',
            'percent' => 10,
            'product_ids' => [$foreignProduct],
        ])
        ->assertStatus(422);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/promocodes', [
            'region_id' => $regionA,
            'code' => 'FOREIGNCATEGORY',
            'type' => 'order_discount',
            'percent' => 10,
            'category_ids' => [$foreignCategory],
        ])
        ->assertStatus(422);
});

it('lists promocodes filtered by region, shop, search and active status', function () {
    $admin = User::factory()->admin()->create();
    $shopA = promocodeApiCreateShop($this, $admin, 'a.promocode.example.com');
    $shopB = promocodeApiCreateShop($this, $admin, 'b.promocode.example.com');
    $regionA = promocodeApiCreateRegion($this, $admin, $shopA, ['uk' => 'A']);
    $regionB = promocodeApiCreateRegion($this, $admin, $shopB, ['uk' => 'B']);
    $promoA = promocodeApiCreatePromocode($this, $admin, $regionA, ['code' => 'ALPHA123']);
    promocodeApiCreatePromocode($this, $admin, $regionB, ['code' => 'BETA456']);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/promocodes?region_id='.$regionA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $promoA);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/promocodes?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $promoA);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/promocodes?search=ALPHA')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $promoA);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/promocodes/'.$promoA.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/promocodes?region_id='.$regionA.'&is_active=0')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $promoA);
});

it('updates a promocode retyping, reflagging, relimiting, rewindowing and re-syncing products/categories', function () {
    $admin = User::factory()->admin()->create();
    $shop = promocodeApiCreateShop($this, $admin, 'promocode.example.com');
    $region = promocodeApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $categoryOld = promocodeApiCreateCategory($this, $admin, $region, ['uk' => 'Стара']);
    $categoryNew = promocodeApiCreateCategory($this, $admin, $region, ['uk' => 'Нова']);
    $productOld = promocodeApiCreateProduct($this, $admin, $region, ['uk' => 'Старий']);
    $productNew = promocodeApiCreateProduct($this, $admin, $region, ['uk' => 'Новий']);
    $promocode = promocodeApiCreatePromocode($this, $admin, $region, [
        'category_ids' => [$categoryOld],
        'product_ids' => [$productOld],
    ]);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/promocodes/'.$promocode, [
            'code' => 'UPDATEDCODE',
            'type' => 'product_discount',
            'amount' => 300,
            'can_used_with_promotions' => true,
            'is_used_once' => true,
            'is_personal' => false,
            'first_order_only' => false,
            'min_order_amount' => 200,
            'max_discount' => 800,
            'limit' => 5,
            'started_at' => '2026-03-01T00:00:00+00:00',
            'expired_at' => '2026-04-01T00:00:00+00:00',
            'product_ids' => [$productNew],
            'category_ids' => [$categoryNew],
        ])
        ->assertOk()
        ->assertJsonPath('result.code', 'UPDATEDCODE')
        ->assertJsonPath('result.type', 'product_discount')
        ->assertJsonPath('result.percent', null)
        ->assertJsonPath('result.amount', 300)
        ->assertJsonPath('result.can_used_with_promotions', true)
        ->assertJsonPath('result.is_used_once', true)
        ->assertJsonPath('result.min_order_amount', 200)
        ->assertJsonPath('result.max_discount', 800)
        ->assertJsonPath('result.limit', 5)
        ->assertJsonPath('result.product_ids.0', $productNew)
        ->assertJsonPath('result.category_ids.0', $categoryNew);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/promocodes/'.$promocode)
        ->assertOk()
        ->assertJsonPath('result.product_ids', [$productNew])
        ->assertJsonPath('result.category_ids', [$categoryNew]);
});

it('deletes a promocode', function () {
    $admin = User::factory()->admin()->create();
    $shop = promocodeApiCreateShop($this, $admin, 'promocode.example.com');
    $region = promocodeApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $promocode = promocodeApiCreatePromocode($this, $admin, $region);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/promocodes/'.$promocode)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/promocodes/'.$promocode)
        ->assertNotFound();
});

it('cascades promocode deletion when the region is deleted', function () {
    $admin = User::factory()->admin()->create();
    $shop = promocodeApiCreateShop($this, $admin, 'promocode.example.com');
    $region = promocodeApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    promocodeApiCreatePromocode($this, $admin, $region);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/regions/'.$region)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/promocodes')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('honours a region-scoped grant for a non-admin listing promocodes', function () {
    $admin = User::factory()->admin()->create();
    $shop = promocodeApiCreateShop($this, $admin, 'promocode.example.com');
    $regionA = promocodeApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = promocodeApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $promoA = promocodeApiCreatePromocode($this, $admin, $regionA);
    promocodeApiCreatePromocode($this, $admin, $regionB);

    $user = User::factory()->create();
    promocodeGrantRegionScoped($user, $regionA, PermissionAction::View);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/promocodes/'.$promoA)
        ->assertOk()
        ->assertJsonPath('result.id', $promoA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/promocodes')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $promoA);
});
