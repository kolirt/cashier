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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function productApiCreateShop(mixed $test, User $admin, string $domain): string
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

function productApiCreateRegion(mixed $test, User $admin, string $shopId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function productApiCreateCategory(mixed $test, User $admin, string $regionId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/categories', [
            'region_id' => $regionId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function productApiCreateTag(mixed $test, User $admin, string $regionId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/tags', [
            'region_id' => $regionId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function productApiCreateIngredient(mixed $test, User $admin, string $regionId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/ingredients', [
            'region_id' => $regionId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function productApiCreateOption(mixed $test, User $admin, string $regionId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/options', [
            'region_id' => $regionId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function productApiCreateProduct(mixed $test, User $admin, string $regionId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/products', [
            'region_id' => $regionId,
            'name' => $name,
            'sort_order' => 3,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function productGrantRegionScoped(User $user, string $regionId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Catalog, $action, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('creates a product with name, description, category and m2m ids and round-trips them on GET', function () {
    $admin = User::factory()->admin()->create();
    $shop = productApiCreateShop($this, $admin, 'prod.example.com');
    $region = productApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $category = productApiCreateCategory($this, $admin, $region, ['uk' => 'Піци']);
    $tag = productApiCreateTag($this, $admin, $region, ['uk' => 'Гостре']);
    $ingredient = productApiCreateIngredient($this, $admin, $region, ['uk' => 'Сир']);
    $option = productApiCreateOption($this, $admin, $region, ['uk' => 'Розмір']);

    $product = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/products', [
            'region_id' => $region,
            'category_id' => $category,
            'name' => ['uk' => 'Піца Маргарита', 'en' => 'Margherita'],
            'description' => ['uk' => 'Класична піца з сиром'],
            'sort_order' => 7,
            'tag_ids' => [$tag],
            'ingredient_ids' => [$ingredient],
            'option_ids' => [$option],
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.region_id', $region)
        ->assertJsonPath('result.category_id', $category)
        ->assertJsonPath('result.name.uk', 'Піца Маргарита')
        ->assertJsonPath('result.name.en', 'Margherita')
        ->assertJsonPath('result.description.uk', 'Класична піца з сиром')
        ->assertJsonPath('result.sort_order', 7)
        ->assertJsonPath('result.tag_ids', [$tag])
        ->assertJsonPath('result.ingredient_ids', [$ingredient])
        ->assertJsonPath('result.option_ids', [$option])
        ->assertJsonPath('result.image', null)
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/products/'.$product)
        ->assertOk()
        ->assertJsonPath('result.category_id', $category)
        ->assertJsonPath('result.name.uk', 'Піца Маргарита')
        ->assertJsonPath('result.description.uk', 'Класична піца з сиром')
        ->assertJsonPath('result.tag_ids', [$tag])
        ->assertJsonPath('result.ingredient_ids', [$ingredient])
        ->assertJsonPath('result.option_ids', [$option]);
});

it('stores an uploaded product image and returns its url', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $shop = productApiCreateShop($this, $admin, 'prod.example.com');
    $region = productApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $response = $this->actingAs($admin, 'crm')
        ->post('/api/crm/products', [
            'region_id' => $region,
            'name' => ['uk' => 'Напої'],
            'image' => UploadedFile::fake()->image('drinks.jpg'),
        ], ['Accept' => 'application/json'])
        ->assertStatus(201);

    expect($response->json('result.image'))->toBeString()->toContain('.jpg');

    $id = $response->json('result.id');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/products/'.$id)
        ->assertOk()
        ->assertJsonPath('result.name.uk', 'Напої');

    expect($this->getJson('/api/crm/products/'.$id)->json('result.image'))->toContain('.jpg');
});

it('lists products filtered by region, by shop and by category', function () {
    $admin = User::factory()->admin()->create();
    $shopA = productApiCreateShop($this, $admin, 'a.example.com');
    $shopB = productApiCreateShop($this, $admin, 'b.example.com');
    $regionA = productApiCreateRegion($this, $admin, $shopA, ['uk' => 'A']);
    $regionB = productApiCreateRegion($this, $admin, $shopB, ['uk' => 'B']);
    $categoryA = productApiCreateCategory($this, $admin, $regionA, ['uk' => 'Cat A']);

    $prodA = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/products', [
            'region_id' => $regionA,
            'category_id' => $categoryA,
            'name' => ['uk' => 'A-prod'],
        ])
        ->assertStatus(201)
        ->json('result.id');

    productApiCreateProduct($this, $admin, $regionB, ['uk' => 'B-prod']);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/products?region_id='.$regionA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $prodA);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/products?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $prodA);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/products?category_id='.$categoryA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $prodA);
});

it('updates a product name, description, category and re-syncs tags', function () {
    $admin = User::factory()->admin()->create();
    $shop = productApiCreateShop($this, $admin, 'prod.example.com');
    $region = productApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $categoryOld = productApiCreateCategory($this, $admin, $region, ['uk' => 'Стара категорія']);
    $categoryNew = productApiCreateCategory($this, $admin, $region, ['uk' => 'Нова категорія']);
    $tagOld = productApiCreateTag($this, $admin, $region, ['uk' => 'Старий тег']);
    $tagNew = productApiCreateTag($this, $admin, $region, ['uk' => 'Новий тег']);

    $product = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/products', [
            'region_id' => $region,
            'category_id' => $categoryOld,
            'name' => ['uk' => 'Стара'],
            'tag_ids' => [$tagOld],
        ])
        ->assertStatus(201)
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/products/'.$product, [
            'category_id' => $categoryNew,
            'name' => ['uk' => 'Нова'],
            'description' => ['uk' => 'Новий опис'],
            'sort_order' => 9,
            'tag_ids' => [$tagNew],
        ])
        ->assertOk()
        ->assertJsonPath('result.name.uk', 'Нова')
        ->assertJsonPath('result.description.uk', 'Новий опис')
        ->assertJsonPath('result.category_id', $categoryNew)
        ->assertJsonPath('result.sort_order', 9)
        ->assertJsonPath('result.tag_ids', [$tagNew]);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/products/'.$product)
        ->assertOk()
        ->assertJsonPath('result.tag_ids', [$tagNew]);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/products/'.$product.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);
});

it('deletes a product', function () {
    $admin = User::factory()->admin()->create();
    $shop = productApiCreateShop($this, $admin, 'prod.example.com');
    $region = productApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $product = productApiCreateProduct($this, $admin, $region, ['uk' => 'Тимчасовий']);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/products/'.$product)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/products/'.$product)
        ->assertNotFound();
});

it('cascades product deletion down the region chain', function () {
    $admin = User::factory()->admin()->create();
    $shop = productApiCreateShop($this, $admin, 'prod.example.com');
    $region = productApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    productApiCreateProduct($this, $admin, $region, ['uk' => 'Дитя']);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/regions/'.$region)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/products')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('rejects a product with an empty name', function () {
    $admin = User::factory()->admin()->create();
    $shop = productApiCreateShop($this, $admin, 'prod.example.com');
    $region = productApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/products', [
            'region_id' => $region,
            'name' => [],
        ])
        ->assertStatus(422);
});

it('honours a region-scoped grant for a non-admin listing products', function () {
    $admin = User::factory()->admin()->create();
    $shop = productApiCreateShop($this, $admin, 'prod.example.com');
    $regionA = productApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = productApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $prodA = productApiCreateProduct($this, $admin, $regionA, ['uk' => 'A-prod']);
    productApiCreateProduct($this, $admin, $regionB, ['uk' => 'B-prod']);

    $user = User::factory()->create();
    productGrantRegionScoped($user, $regionA, PermissionAction::View);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/products/'.$prodA)
        ->assertOk()
        ->assertJsonPath('result.id', $prodA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/products')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $prodA);
});

it('rejects a category from another region with 422 on category_id', function () {
    $admin = User::factory()->admin()->create();
    $shop = productApiCreateShop($this, $admin, 'p.example.com');
    $regionA = productApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = productApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $foreignCategory = productApiCreateCategory($this, $admin, $regionB, ['uk' => 'Чужа']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/products', [
            'region_id' => $regionA,
            'name' => ['uk' => 'Продукт'],
            'category_id' => $foreignCategory,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('category_id');
});

it('rejects a tag from another region with 422 on tag_ids', function () {
    $admin = User::factory()->admin()->create();
    $shop = productApiCreateShop($this, $admin, 'p.example.com');
    $regionA = productApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = productApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $foreignTag = productApiCreateTag($this, $admin, $regionB, ['uk' => 'Чужий']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/products', [
            'region_id' => $regionA,
            'name' => ['uk' => 'Продукт'],
            'tag_ids' => [$foreignTag],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('tag_ids.0');
});

it('returns 404 for a nonexistent category id on create', function () {
    $admin = User::factory()->admin()->create();
    $shop = productApiCreateShop($this, $admin, 'p.example.com');
    $region = productApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/products', [
            'region_id' => $region,
            'name' => ['uk' => 'Продукт'],
            'category_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
        ])
        ->assertNotFound();
});

it('returns 404 for a nonexistent tag id on create', function () {
    $admin = User::factory()->admin()->create();
    $shop = productApiCreateShop($this, $admin, 'p.example.com');
    $region = productApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/products', [
            'region_id' => $region,
            'name' => ['uk' => 'Продукт'],
            'tag_ids' => ['01ARZ3NDEKTSV4RRFFQ69G5FAV'],
        ])
        ->assertNotFound();
});

it('rejects foreign-region ingredient and option ids on update with 422', function () {
    $admin = User::factory()->admin()->create();
    $shop = productApiCreateShop($this, $admin, 'p.example.com');
    $regionA = productApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = productApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $product = productApiCreateProduct($this, $admin, $regionA, ['uk' => 'Продукт']);
    $foreignIngredient = productApiCreateIngredient($this, $admin, $regionB, ['uk' => 'Чужий']);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/products/'.$product, [
            'name' => ['uk' => 'Продукт'],
            'ingredient_ids' => [$foreignIngredient],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('ingredient_ids.0');

    $foreignOption = productApiCreateOption($this, $admin, $regionB, ['uk' => 'Чужа']);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/products/'.$product, [
            'name' => ['uk' => 'Продукт'],
            'option_ids' => [$foreignOption],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('option_ids.0');
});
