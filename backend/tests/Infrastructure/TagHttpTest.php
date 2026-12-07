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

function tagApiCreateShop(mixed $test, User $admin, string $domain): string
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

function tagApiCreateRegion(mixed $test, User $admin, string $shopId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function tagApiCreateTag(mixed $test, User $admin, string $regionId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/tags', [
            'region_id' => $regionId,
            'name' => $name,
            'sort_order' => 3,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function tagGrantRegionScoped(User $user, string $regionId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Catalog, $action, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('creates a tag with a localized name object under a region', function () {
    $admin = User::factory()->admin()->create();
    $shop = tagApiCreateShop($this, $admin, 'tag.example.com');
    $region = tagApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $tag = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/tags', [
            'region_id' => $region,
            'name' => ['uk' => 'Гостре', 'en' => 'Spicy'],
            'sort_order' => 7,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.region_id', $region)
        ->assertJsonPath('result.name.uk', 'Гостре')
        ->assertJsonPath('result.name.en', 'Spicy')
        ->assertJsonPath('result.sort_order', 7)
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/tags/'.$tag)
        ->assertOk()
        ->assertJsonPath('result.name.uk', 'Гостре');
});

it('lists tags filtered by region and by shop', function () {
    $admin = User::factory()->admin()->create();
    $shopA = tagApiCreateShop($this, $admin, 'a.tag.example.com');
    $shopB = tagApiCreateShop($this, $admin, 'b.tag.example.com');
    $regionA = tagApiCreateRegion($this, $admin, $shopA, ['uk' => 'A']);
    $regionB = tagApiCreateRegion($this, $admin, $shopB, ['uk' => 'B']);
    $tagA = tagApiCreateTag($this, $admin, $regionA, ['uk' => 'A-tag']);
    tagApiCreateTag($this, $admin, $regionB, ['uk' => 'B-tag']);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/tags?region_id='.$regionA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $tagA);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/tags?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $tagA);
});

it('updates a tag name and toggles it', function () {
    $admin = User::factory()->admin()->create();
    $shop = tagApiCreateShop($this, $admin, 'tag.example.com');
    $region = tagApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $tag = tagApiCreateTag($this, $admin, $region, ['uk' => 'Стара']);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/tags/'.$tag, [
            'name' => ['uk' => 'Нова'],
            'sort_order' => 9,
        ])
        ->assertOk()
        ->assertJsonPath('result.name.uk', 'Нова')
        ->assertJsonPath('result.sort_order', 9);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/tags/'.$tag.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);
});

it('deletes a tag', function () {
    $admin = User::factory()->admin()->create();
    $shop = tagApiCreateShop($this, $admin, 'tag.example.com');
    $region = tagApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $tag = tagApiCreateTag($this, $admin, $region, ['uk' => 'Тимчасова']);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/tags/'.$tag)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/tags/'.$tag)
        ->assertNotFound();
});

it('cascades tag deletion down the region chain', function () {
    $admin = User::factory()->admin()->create();
    $shop = tagApiCreateShop($this, $admin, 'tag.example.com');
    $region = tagApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    tagApiCreateTag($this, $admin, $region, ['uk' => 'Дитя']);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/regions/'.$region)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/tags')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('rejects a tag with an empty name', function () {
    $admin = User::factory()->admin()->create();
    $shop = tagApiCreateShop($this, $admin, 'tag.example.com');
    $region = tagApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/tags', [
            'region_id' => $region,
            'name' => [],
        ])
        ->assertStatus(422);
});

it('honours a region-scoped grant for a non-admin listing tags', function () {
    $admin = User::factory()->admin()->create();
    $shop = tagApiCreateShop($this, $admin, 'tag.example.com');
    $regionA = tagApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = tagApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $tagA = tagApiCreateTag($this, $admin, $regionA, ['uk' => 'A-tag']);
    tagApiCreateTag($this, $admin, $regionB, ['uk' => 'B-tag']);

    $user = User::factory()->create();
    tagGrantRegionScoped($user, $regionA, PermissionAction::View);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/tags/'.$tagA)
        ->assertOk()
        ->assertJsonPath('result.id', $tagA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/tags')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $tagA);
});
