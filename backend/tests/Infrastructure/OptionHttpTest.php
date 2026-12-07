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

function optionApiCreateShop(mixed $test, User $admin, string $domain): string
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

function optionApiCreateRegion(mixed $test, User $admin, string $shopId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function optionApiCreateOption(mixed $test, User $admin, string $regionId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/options', [
            'region_id' => $regionId,
            'name' => $name,
            'sort_order' => 3,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function optionGrantRegionScoped(User $user, string $regionId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Catalog, $action, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('creates an option with a localized name object under a region', function () {
    $admin = User::factory()->admin()->create();
    $shop = optionApiCreateShop($this, $admin, 'option.example.com');
    $region = optionApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $option = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/options', [
            'region_id' => $region,
            'name' => ['uk' => 'Великий', 'en' => 'Large'],
            'sort_order' => 7,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.region_id', $region)
        ->assertJsonPath('result.name.uk', 'Великий')
        ->assertJsonPath('result.name.en', 'Large')
        ->assertJsonPath('result.sort_order', 7)
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/options/'.$option)
        ->assertOk()
        ->assertJsonPath('result.name.uk', 'Великий');
});

it('lists options filtered by region and by shop', function () {
    $admin = User::factory()->admin()->create();
    $shopA = optionApiCreateShop($this, $admin, 'a.option.example.com');
    $shopB = optionApiCreateShop($this, $admin, 'b.option.example.com');
    $regionA = optionApiCreateRegion($this, $admin, $shopA, ['uk' => 'A']);
    $regionB = optionApiCreateRegion($this, $admin, $shopB, ['uk' => 'B']);
    $optionA = optionApiCreateOption($this, $admin, $regionA, ['uk' => 'A-option']);
    optionApiCreateOption($this, $admin, $regionB, ['uk' => 'B-option']);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/options?region_id='.$regionA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $optionA);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/options?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $optionA);
});

it('updates an option name and toggles it', function () {
    $admin = User::factory()->admin()->create();
    $shop = optionApiCreateShop($this, $admin, 'option.example.com');
    $region = optionApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $option = optionApiCreateOption($this, $admin, $region, ['uk' => 'Старий']);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/options/'.$option, [
            'name' => ['uk' => 'Новий'],
            'sort_order' => 9,
        ])
        ->assertOk()
        ->assertJsonPath('result.name.uk', 'Новий')
        ->assertJsonPath('result.sort_order', 9);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/options/'.$option.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);
});

it('deletes an option', function () {
    $admin = User::factory()->admin()->create();
    $shop = optionApiCreateShop($this, $admin, 'option.example.com');
    $region = optionApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $option = optionApiCreateOption($this, $admin, $region, ['uk' => 'Тимчасовий']);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/options/'.$option)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/options/'.$option)
        ->assertNotFound();
});

it('cascades option deletion down the region chain', function () {
    $admin = User::factory()->admin()->create();
    $shop = optionApiCreateShop($this, $admin, 'option.example.com');
    $region = optionApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    optionApiCreateOption($this, $admin, $region, ['uk' => 'Дитя']);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/regions/'.$region)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/options')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('rejects an option with an empty name', function () {
    $admin = User::factory()->admin()->create();
    $shop = optionApiCreateShop($this, $admin, 'option.example.com');
    $region = optionApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/options', [
            'region_id' => $region,
            'name' => [],
        ])
        ->assertStatus(422);
});

it('honours a region-scoped grant for a non-admin listing options', function () {
    $admin = User::factory()->admin()->create();
    $shop = optionApiCreateShop($this, $admin, 'option.example.com');
    $regionA = optionApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = optionApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $optionA = optionApiCreateOption($this, $admin, $regionA, ['uk' => 'A-option']);
    optionApiCreateOption($this, $admin, $regionB, ['uk' => 'B-option']);

    $user = User::factory()->create();
    optionGrantRegionScoped($user, $regionA, PermissionAction::View);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/options/'.$optionA)
        ->assertOk()
        ->assertJsonPath('result.id', $optionA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/options')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $optionA);
});
