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

function productVariationApiCreateShop(mixed $test, User $admin, string $domain): string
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

function productVariationApiCreateRegion(mixed $test, User $admin, string $shopId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function productVariationApiCreateProduct(mixed $test, User $admin, string $regionId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/products', [
            'region_id' => $regionId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function productVariationApiCreateProductVariation(mixed $test, User $admin, string $productId, array $overrides = []): string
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

function productVariationGrantRegionScoped(User $user, string $regionId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Catalog, $action, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('creates a product variation under a product with all fields round-tripping', function () {
    $admin = User::factory()->admin()->create();
    $shop = productVariationApiCreateShop($this, $admin, 'variation.example.com');
    $region = productVariationApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $product = productVariationApiCreateProduct($this, $admin, $region, ['uk' => 'Піца']);

    $variationId = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/product-variations', [
            'product_id' => $product,
            'price' => 15000,
            'frontpad_id' => 42,
            'external_codes' => ['glovo' => '12345', 'bolt' => '67890'],
            'weight' => 350,
            'quantity' => 5,
            'sort_order' => 3,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.product_id', $product)
        ->assertJsonPath('result.price', 15000)
        ->assertJsonPath('result.frontpad_id', 42)
        ->assertJsonPath('result.external_codes.glovo', '12345')
        ->assertJsonPath('result.external_codes.bolt', '67890')
        ->assertJsonPath('result.weight', 350)
        ->assertJsonPath('result.quantity', 5)
        ->assertJsonPath('result.sort_order', 3)
        ->assertJsonPath('result.is_active', true)
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/product-variations/'.$variationId)
        ->assertOk()
        ->assertJsonPath('result.product_id', $product)
        ->assertJsonPath('result.price', 15000)
        ->assertJsonPath('result.weight', 350)
        ->assertJsonPath('result.quantity', 5);
});

it('allows a product variation without a frontpad id, external codes, weight or quantity', function () {
    $admin = User::factory()->admin()->create();
    $shop = productVariationApiCreateShop($this, $admin, 'variation.example.com');
    $region = productVariationApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $product = productVariationApiCreateProduct($this, $admin, $region, ['uk' => 'Піца']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/product-variations', [
            'product_id' => $product,
            'price' => 500,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.price', 500)
        ->assertJsonPath('result.frontpad_id', null)
        ->assertJsonPath('result.external_codes', null)
        ->assertJsonPath('result.weight', null)
        ->assertJsonPath('result.quantity', null);
});

it('lists product variations filtered by product, region and shop', function () {
    $admin = User::factory()->admin()->create();
    $shopA = productVariationApiCreateShop($this, $admin, 'a.variation.example.com');
    $shopB = productVariationApiCreateShop($this, $admin, 'b.variation.example.com');
    $regionA = productVariationApiCreateRegion($this, $admin, $shopA, ['uk' => 'A']);
    $regionB = productVariationApiCreateRegion($this, $admin, $shopB, ['uk' => 'B']);
    $productA = productVariationApiCreateProduct($this, $admin, $regionA, ['uk' => 'A-product']);
    $productB = productVariationApiCreateProduct($this, $admin, $regionB, ['uk' => 'B-product']);
    $variationA = productVariationApiCreateProductVariation($this, $admin, $productA);
    productVariationApiCreateProductVariation($this, $admin, $productB);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/product-variations?product_id='.$productA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $variationA);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/product-variations?region_id='.$regionA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $variationA);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/product-variations?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $variationA);
});

it('updates a product variation price and weight, then toggles it', function () {
    $admin = User::factory()->admin()->create();
    $shop = productVariationApiCreateShop($this, $admin, 'variation.example.com');
    $region = productVariationApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $product = productVariationApiCreateProduct($this, $admin, $region, ['uk' => 'Піца']);
    $variation = productVariationApiCreateProductVariation($this, $admin, $product, ['weight' => 200]);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/product-variations/'.$variation, [
            'price' => 20000,
            'weight' => 400,
            'sort_order' => 1,
        ])
        ->assertOk()
        ->assertJsonPath('result.price', 20000)
        ->assertJsonPath('result.weight', 400)
        ->assertJsonPath('result.sort_order', 1);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/product-variations/'.$variation.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);
});

it('deletes a product variation', function () {
    $admin = User::factory()->admin()->create();
    $shop = productVariationApiCreateShop($this, $admin, 'variation.example.com');
    $region = productVariationApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $product = productVariationApiCreateProduct($this, $admin, $region, ['uk' => 'Піца']);
    $variation = productVariationApiCreateProductVariation($this, $admin, $product);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/product-variations/'.$variation)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/product-variations/'.$variation)
        ->assertNotFound();
});

it('cascades product variation deletion when the parent product is deleted', function () {
    $admin = User::factory()->admin()->create();
    $shop = productVariationApiCreateShop($this, $admin, 'variation.example.com');
    $region = productVariationApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $product = productVariationApiCreateProduct($this, $admin, $region, ['uk' => 'Піца']);
    productVariationApiCreateProductVariation($this, $admin, $product);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/products/'.$product)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/product-variations')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('cascades product variation deletion down the region chain', function () {
    $admin = User::factory()->admin()->create();
    $shop = productVariationApiCreateShop($this, $admin, 'variation.example.com');
    $region = productVariationApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $product = productVariationApiCreateProduct($this, $admin, $region, ['uk' => 'Піца']);
    productVariationApiCreateProductVariation($this, $admin, $product);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/regions/'.$region)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/product-variations')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('honours a region-scoped grant for a non-admin listing product variations', function () {
    $admin = User::factory()->admin()->create();
    $shop = productVariationApiCreateShop($this, $admin, 'variation.example.com');
    $regionA = productVariationApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = productVariationApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $productA = productVariationApiCreateProduct($this, $admin, $regionA, ['uk' => 'A-product']);
    $productB = productVariationApiCreateProduct($this, $admin, $regionB, ['uk' => 'B-product']);
    $variationA = productVariationApiCreateProductVariation($this, $admin, $productA);
    productVariationApiCreateProductVariation($this, $admin, $productB);

    $user = User::factory()->create();
    productVariationGrantRegionScoped($user, $regionA, PermissionAction::View);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/product-variations/'.$variationA)
        ->assertOk()
        ->assertJsonPath('result.id', $variationA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/product-variations')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $variationA);
});

it('returns 404 for a nonexistent product id on variation create', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/product-variations', [
            'product_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
            'price' => 1000,
        ])
        ->assertNotFound();
});

it('forbids creating a variation under a product from a foreign region', function () {
    $admin = User::factory()->admin()->create();
    $shop = productVariationApiCreateShop($this, $admin, 'pv.example.com');
    $regionA = productVariationApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = productVariationApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $foreignProduct = productVariationApiCreateProduct($this, $admin, $regionB, ['uk' => 'Чужий']);

    $user = User::factory()->create();
    productVariationGrantRegionScoped($user, $regionA, PermissionAction::Create);

    $this->actingAs($user, 'crm')
        ->postJson('/api/crm/product-variations', [
            'product_id' => $foreignProduct,
            'price' => 1000,
        ])
        ->assertForbidden();
});
