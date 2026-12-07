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

function categoryApiCreateShop(mixed $test, User $admin, string $domain): string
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

function categoryApiCreateRegion(mixed $test, User $admin, string $shopId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function categoryApiCreateCategory(mixed $test, User $admin, string $regionId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/categories', [
            'region_id' => $regionId,
            'name' => $name,
            'sort_order' => 3,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function categoryGrantRegionScoped(User $user, string $regionId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Catalog, $action, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('creates a category with a localized name object under a region', function () {
    $admin = User::factory()->admin()->create();
    $shop = categoryApiCreateShop($this, $admin, 'cat.example.com');
    $region = categoryApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $category = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/categories', [
            'region_id' => $region,
            'name' => ['uk' => 'Піца', 'en' => 'Pizza'],
            'sort_order' => 7,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.region_id', $region)
        ->assertJsonPath('result.name.uk', 'Піца')
        ->assertJsonPath('result.name.en', 'Pizza')
        ->assertJsonPath('result.sort_order', 7)
        ->assertJsonPath('result.image', null)
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/categories/'.$category)
        ->assertOk()
        ->assertJsonPath('result.name.uk', 'Піца');
});

it('stores an uploaded category image and returns its url', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $shop = categoryApiCreateShop($this, $admin, 'cat.example.com');
    $region = categoryApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $response = $this->actingAs($admin, 'crm')
        ->post('/api/crm/categories', [
            'region_id' => $region,
            'name' => ['uk' => 'Напої'],
            'image' => UploadedFile::fake()->image('drinks.jpg'),
        ], ['Accept' => 'application/json'])
        ->assertStatus(201);

    expect($response->json('result.image'))->toBeString()->toContain('.jpg');

    $id = $response->json('result.id');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/categories/'.$id)
        ->assertOk()
        ->assertJsonPath('result.name.uk', 'Напої');

    expect($this->getJson('/api/crm/categories/'.$id)->json('result.image'))->toContain('.jpg');
});

it('lists categories filtered by region and by shop', function () {
    $admin = User::factory()->admin()->create();
    $shopA = categoryApiCreateShop($this, $admin, 'a.example.com');
    $shopB = categoryApiCreateShop($this, $admin, 'b.example.com');
    $regionA = categoryApiCreateRegion($this, $admin, $shopA, ['uk' => 'A']);
    $regionB = categoryApiCreateRegion($this, $admin, $shopB, ['uk' => 'B']);
    $catA = categoryApiCreateCategory($this, $admin, $regionA, ['uk' => 'A-cat']);
    categoryApiCreateCategory($this, $admin, $regionB, ['uk' => 'B-cat']);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/categories?region_id='.$regionA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $catA);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/categories?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $catA);
});

it('updates a category name and toggles it', function () {
    $admin = User::factory()->admin()->create();
    $shop = categoryApiCreateShop($this, $admin, 'cat.example.com');
    $region = categoryApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $category = categoryApiCreateCategory($this, $admin, $region, ['uk' => 'Стара']);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/categories/'.$category, [
            'name' => ['uk' => 'Нова'],
            'sort_order' => 9,
        ])
        ->assertOk()
        ->assertJsonPath('result.name.uk', 'Нова')
        ->assertJsonPath('result.sort_order', 9);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/categories/'.$category.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);
});

it('deletes a category', function () {
    $admin = User::factory()->admin()->create();
    $shop = categoryApiCreateShop($this, $admin, 'cat.example.com');
    $region = categoryApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $category = categoryApiCreateCategory($this, $admin, $region, ['uk' => 'Тимчасова']);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/categories/'.$category)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/categories/'.$category)
        ->assertNotFound();
});

it('cascades category deletion down the region chain', function () {
    $admin = User::factory()->admin()->create();
    $shop = categoryApiCreateShop($this, $admin, 'cat.example.com');
    $region = categoryApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    categoryApiCreateCategory($this, $admin, $region, ['uk' => 'Дитя']);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/regions/'.$region)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/categories')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('rejects a category with an empty name', function () {
    $admin = User::factory()->admin()->create();
    $shop = categoryApiCreateShop($this, $admin, 'cat.example.com');
    $region = categoryApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/categories', [
            'region_id' => $region,
            'name' => [],
        ])
        ->assertStatus(422);
});

it('honours a region-scoped grant for a non-admin listing categories', function () {
    $admin = User::factory()->admin()->create();
    $shop = categoryApiCreateShop($this, $admin, 'cat.example.com');
    $regionA = categoryApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = categoryApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $catA = categoryApiCreateCategory($this, $admin, $regionA, ['uk' => 'A-cat']);
    categoryApiCreateCategory($this, $admin, $regionB, ['uk' => 'B-cat']);

    $user = User::factory()->create();
    categoryGrantRegionScoped($user, $regionA, PermissionAction::View);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/categories/'.$catA)
        ->assertOk()
        ->assertJsonPath('result.id', $catA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/categories')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $catA);
});
