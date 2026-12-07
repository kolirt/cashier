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

function ingredientApiCreateShop(mixed $test, User $admin, string $domain): string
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

function ingredientApiCreateRegion(mixed $test, User $admin, string $shopId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function ingredientApiCreateIngredient(mixed $test, User $admin, string $regionId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/ingredients', [
            'region_id' => $regionId,
            'name' => $name,
            'sort_order' => 3,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function ingredientGrantRegionScoped(User $user, string $regionId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Catalog, $action, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('creates an ingredient with a localized name object under a region', function () {
    $admin = User::factory()->admin()->create();
    $shop = ingredientApiCreateShop($this, $admin, 'ingredient.example.com');
    $region = ingredientApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $ingredient = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/ingredients', [
            'region_id' => $region,
            'name' => ['uk' => 'Сир', 'en' => 'Cheese'],
            'sort_order' => 7,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.region_id', $region)
        ->assertJsonPath('result.name.uk', 'Сир')
        ->assertJsonPath('result.name.en', 'Cheese')
        ->assertJsonPath('result.sort_order', 7)
        ->assertJsonPath('result.frontpad_id', null)
        ->assertJsonPath('result.external_codes', null)
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/ingredients/'.$ingredient)
        ->assertOk()
        ->assertJsonPath('result.name.uk', 'Сир');
});

it('round-trips frontpad_id and external_codes on create and get', function () {
    $admin = User::factory()->admin()->create();
    $shop = ingredientApiCreateShop($this, $admin, 'ingredient.example.com');
    $region = ingredientApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $ingredient = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/ingredients', [
            'region_id' => $region,
            'name' => ['uk' => 'Бринза'],
            'frontpad_id' => 42,
            'external_codes' => ['glovo' => '12345', 'bolt' => '67890'],
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.frontpad_id', 42)
        ->assertJsonPath('result.external_codes.glovo', '12345')
        ->assertJsonPath('result.external_codes.bolt', '67890')
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/ingredients/'.$ingredient)
        ->assertOk()
        ->assertJsonPath('result.frontpad_id', 42)
        ->assertJsonPath('result.external_codes.glovo', '12345')
        ->assertJsonPath('result.external_codes.bolt', '67890');

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/ingredients/'.$ingredient, [
            'name' => ['uk' => 'Бринза'],
            'frontpad_id' => 99,
            'external_codes' => ['glovo' => '99999'],
        ])
        ->assertOk()
        ->assertJsonPath('result.frontpad_id', 99)
        ->assertJsonPath('result.external_codes.glovo', '99999');
});

it('lists ingredients filtered by region and by shop', function () {
    $admin = User::factory()->admin()->create();
    $shopA = ingredientApiCreateShop($this, $admin, 'a.ingredient.example.com');
    $shopB = ingredientApiCreateShop($this, $admin, 'b.ingredient.example.com');
    $regionA = ingredientApiCreateRegion($this, $admin, $shopA, ['uk' => 'A']);
    $regionB = ingredientApiCreateRegion($this, $admin, $shopB, ['uk' => 'B']);
    $ingredientA = ingredientApiCreateIngredient($this, $admin, $regionA, ['uk' => 'A-ingredient']);
    ingredientApiCreateIngredient($this, $admin, $regionB, ['uk' => 'B-ingredient']);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/ingredients?region_id='.$regionA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $ingredientA);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/ingredients?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $ingredientA);
});

it('updates an ingredient name and toggles it', function () {
    $admin = User::factory()->admin()->create();
    $shop = ingredientApiCreateShop($this, $admin, 'ingredient.example.com');
    $region = ingredientApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $ingredient = ingredientApiCreateIngredient($this, $admin, $region, ['uk' => 'Стара']);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/ingredients/'.$ingredient, [
            'name' => ['uk' => 'Нова'],
            'sort_order' => 9,
        ])
        ->assertOk()
        ->assertJsonPath('result.name.uk', 'Нова')
        ->assertJsonPath('result.sort_order', 9);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/ingredients/'.$ingredient.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);
});

it('deletes an ingredient', function () {
    $admin = User::factory()->admin()->create();
    $shop = ingredientApiCreateShop($this, $admin, 'ingredient.example.com');
    $region = ingredientApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $ingredient = ingredientApiCreateIngredient($this, $admin, $region, ['uk' => 'Тимчасова']);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/ingredients/'.$ingredient)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/ingredients/'.$ingredient)
        ->assertNotFound();
});

it('cascades ingredient deletion down the region chain', function () {
    $admin = User::factory()->admin()->create();
    $shop = ingredientApiCreateShop($this, $admin, 'ingredient.example.com');
    $region = ingredientApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    ingredientApiCreateIngredient($this, $admin, $region, ['uk' => 'Дитя']);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/regions/'.$region)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/ingredients')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('rejects an ingredient with an empty name', function () {
    $admin = User::factory()->admin()->create();
    $shop = ingredientApiCreateShop($this, $admin, 'ingredient.example.com');
    $region = ingredientApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/ingredients', [
            'region_id' => $region,
            'name' => [],
        ])
        ->assertStatus(422);
});

it('honours a region-scoped grant for a non-admin listing ingredients', function () {
    $admin = User::factory()->admin()->create();
    $shop = ingredientApiCreateShop($this, $admin, 'ingredient.example.com');
    $regionA = ingredientApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = ingredientApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $ingredientA = ingredientApiCreateIngredient($this, $admin, $regionA, ['uk' => 'A-ingredient']);
    ingredientApiCreateIngredient($this, $admin, $regionB, ['uk' => 'B-ingredient']);

    $user = User::factory()->create();
    ingredientGrantRegionScoped($user, $regionA, PermissionAction::View);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/ingredients/'.$ingredientA)
        ->assertOk()
        ->assertJsonPath('result.id', $ingredientA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/ingredients')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $ingredientA);
});
