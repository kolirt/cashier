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

function discountApiCreateShop(mixed $test, User $admin, string $domain): string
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

function discountApiCreateRegion(mixed $test, User $admin, string $shopId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function discountApiCreateProduct(mixed $test, User $admin, string $regionId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/products', [
            'region_id' => $regionId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function discountApiCreateProductVariation(mixed $test, User $admin, string $productId, array $overrides = []): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/product-variations', [
            'product_id' => $productId,
            'price' => 1000,
            ...$overrides,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function discountApiCreateDiscount(mixed $test, User $admin, string $regionId, string $variationId, array $overrides = []): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/discounts', [
            'region_id' => $regionId,
            'product_variation_id' => $variationId,
            'price' => 500,
            ...$overrides,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function discountGrantRegionScoped(User $user, string $regionId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Promo, $action, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('creates a discount under a product variation with all fields round-tripping', function () {
    $admin = User::factory()->admin()->create();
    $shop = discountApiCreateShop($this, $admin, 'discount.example.com');
    $region = discountApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $product = discountApiCreateProduct($this, $admin, $region, ['uk' => 'Піца']);
    $variation = discountApiCreateProductVariation($this, $admin, $product);

    $discountId = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/discounts', [
            'region_id' => $region,
            'product_variation_id' => $variation,
            'price' => 750,
            'start_at' => '2026-01-01T00:00:00+00:00',
            'end_at' => '2026-02-01T00:00:00+00:00',
            'quantity' => 3,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.region_id', $region)
        ->assertJsonPath('result.product_variation_id', $variation)
        ->assertJsonPath('result.price', 750)
        ->assertJsonPath('result.quantity', 3)
        ->assertJsonPath('result.is_active', true)
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/discounts/'.$discountId)
        ->assertOk()
        ->assertJsonPath('result.price', 750)
        ->assertJsonPath('result.quantity', 3);
});

it('allows a discount without a window or quantity', function () {
    $admin = User::factory()->admin()->create();
    $shop = discountApiCreateShop($this, $admin, 'discount.example.com');
    $region = discountApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $product = discountApiCreateProduct($this, $admin, $region, ['uk' => 'Піца']);
    $variation = discountApiCreateProductVariation($this, $admin, $product);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/discounts', [
            'region_id' => $region,
            'product_variation_id' => $variation,
            'price' => 500,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.price', 500)
        ->assertJsonPath('result.start_at', null)
        ->assertJsonPath('result.end_at', null)
        ->assertJsonPath('result.quantity', null);
});

it('lists discounts filtered by region, shop and product variation', function () {
    $admin = User::factory()->admin()->create();
    $shopA = discountApiCreateShop($this, $admin, 'a.discount.example.com');
    $shopB = discountApiCreateShop($this, $admin, 'b.discount.example.com');
    $regionA = discountApiCreateRegion($this, $admin, $shopA, ['uk' => 'A']);
    $regionB = discountApiCreateRegion($this, $admin, $shopB, ['uk' => 'B']);
    $productA = discountApiCreateProduct($this, $admin, $regionA, ['uk' => 'A-product']);
    $productB = discountApiCreateProduct($this, $admin, $regionB, ['uk' => 'B-product']);
    $variationA = discountApiCreateProductVariation($this, $admin, $productA);
    $variationB = discountApiCreateProductVariation($this, $admin, $productB);
    $discountA = discountApiCreateDiscount($this, $admin, $regionA, $variationA);
    discountApiCreateDiscount($this, $admin, $regionB, $variationB);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/discounts?region_id='.$regionA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $discountA);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/discounts?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $discountA);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/discounts?product_variation_id='.$variationA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $discountA);
});

it('updates a discount price, window and quantity, then toggles it', function () {
    $admin = User::factory()->admin()->create();
    $shop = discountApiCreateShop($this, $admin, 'discount.example.com');
    $region = discountApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $product = discountApiCreateProduct($this, $admin, $region, ['uk' => 'Піца']);
    $variation = discountApiCreateProductVariation($this, $admin, $product);
    $discount = discountApiCreateDiscount($this, $admin, $region, $variation);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/discounts/'.$discount, [
            'price' => 900,
            'start_at' => '2026-03-01T00:00:00+00:00',
            'end_at' => '2026-04-01T00:00:00+00:00',
            'quantity' => 7,
        ])
        ->assertOk()
        ->assertJsonPath('result.price', 900)
        ->assertJsonPath('result.quantity', 7);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/discounts/'.$discount.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);
});

it('deletes a discount', function () {
    $admin = User::factory()->admin()->create();
    $shop = discountApiCreateShop($this, $admin, 'discount.example.com');
    $region = discountApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $product = discountApiCreateProduct($this, $admin, $region, ['uk' => 'Піца']);
    $variation = discountApiCreateProductVariation($this, $admin, $product);
    $discount = discountApiCreateDiscount($this, $admin, $region, $variation);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/discounts/'.$discount)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/discounts/'.$discount)
        ->assertNotFound();
});

it('cascades discount deletion when the product variation is deleted', function () {
    $admin = User::factory()->admin()->create();
    $shop = discountApiCreateShop($this, $admin, 'discount.example.com');
    $region = discountApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $product = discountApiCreateProduct($this, $admin, $region, ['uk' => 'Піца']);
    $variation = discountApiCreateProductVariation($this, $admin, $product);
    discountApiCreateDiscount($this, $admin, $region, $variation);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/product-variations/'.$variation)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/discounts')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('cascades discount deletion when the region is deleted', function () {
    $admin = User::factory()->admin()->create();
    $shop = discountApiCreateShop($this, $admin, 'discount.example.com');
    $region = discountApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $product = discountApiCreateProduct($this, $admin, $region, ['uk' => 'Піца']);
    $variation = discountApiCreateProductVariation($this, $admin, $product);
    discountApiCreateDiscount($this, $admin, $region, $variation);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/regions/'.$region)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/discounts')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('returns 404 for a nonexistent product variation id on discount create', function () {
    $admin = User::factory()->admin()->create();
    $shop = discountApiCreateShop($this, $admin, 'discount.example.com');
    $region = discountApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/discounts', [
            'region_id' => $region,
            'product_variation_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
            'price' => 500,
        ])
        ->assertNotFound();
});

it('forbids a discount referencing a variation from a foreign region', function () {
    $admin = User::factory()->admin()->create();
    $shop = discountApiCreateShop($this, $admin, 'discount.example.com');
    $regionA = discountApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = discountApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $foreignProduct = discountApiCreateProduct($this, $admin, $regionB, ['uk' => 'Чужий']);
    $foreignVariation = discountApiCreateProductVariation($this, $admin, $foreignProduct);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/discounts', [
            'region_id' => $regionA,
            'product_variation_id' => $foreignVariation,
            'price' => 500,
        ])
        ->assertStatus(422);
});

it('rejects a discount with an end_at before start_at', function () {
    $admin = User::factory()->admin()->create();
    $shop = discountApiCreateShop($this, $admin, 'discount.example.com');
    $region = discountApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $product = discountApiCreateProduct($this, $admin, $region, ['uk' => 'Піца']);
    $variation = discountApiCreateProductVariation($this, $admin, $product);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/discounts', [
            'region_id' => $region,
            'product_variation_id' => $variation,
            'price' => 500,
            'start_at' => '2026-02-01T00:00:00+00:00',
            'end_at' => '2026-01-01T00:00:00+00:00',
        ])
        ->assertStatus(422);
});

it('honours a region-scoped grant for a non-admin listing discounts', function () {
    $admin = User::factory()->admin()->create();
    $shop = discountApiCreateShop($this, $admin, 'discount.example.com');
    $regionA = discountApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = discountApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $productA = discountApiCreateProduct($this, $admin, $regionA, ['uk' => 'A-product']);
    $productB = discountApiCreateProduct($this, $admin, $regionB, ['uk' => 'B-product']);
    $variationA = discountApiCreateProductVariation($this, $admin, $productA);
    $variationB = discountApiCreateProductVariation($this, $admin, $productB);
    $discountA = discountApiCreateDiscount($this, $admin, $regionA, $variationA);
    discountApiCreateDiscount($this, $admin, $regionB, $variationB);

    $user = User::factory()->create();
    discountGrantRegionScoped($user, $regionA, PermissionAction::View);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/discounts/'.$discountA)
        ->assertOk()
        ->assertJsonPath('result.id', $discountA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/discounts')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $discountA);
});
