<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\User;

function shopFilterCreateShop(mixed $test, User $admin, string $domain): string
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

function shopFilterCreateRegion(mixed $test, User $admin, string $shopId): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => ['uk' => 'Регіон'],
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function shopFilterCreateCity(mixed $test, User $admin, string $regionId): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/cities', [
            'region_id' => $regionId,
            'name' => ['uk' => 'Місто'],
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function shopFilterCreateKitchen(mixed $test, User $admin, string $regionId, string $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/kitchens', [
            'region_id' => $regionId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

/**
 * Build two shops, each with a region, and run the callback to seed one record
 * per shop; returns [shopAId, recordAId, recordBId].
 *
 * @return array{0: string, 1: string, 2: string}
 */
function shopFilterTwoShops(mixed $test, User $admin, string $prefix, callable $seed): array
{
    $shopA = shopFilterCreateShop($test, $admin, $prefix.'-a.example.com');
    $shopB = shopFilterCreateShop($test, $admin, $prefix.'-b.example.com');
    $regionA = shopFilterCreateRegion($test, $admin, $shopA);
    $regionB = shopFilterCreateRegion($test, $admin, $shopB);

    return [$shopA, $seed($regionA, 'A'), $seed($regionB, 'B')];
}

it('filters cities by shop_id', function () {
    $admin = User::factory()->admin()->create();

    [$shopA, $cityA] = shopFilterTwoShops($this, $admin, 'city', fn (string $region) => shopFilterCreateCity($this, $admin, $region));

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/cities?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $cityA);
});

it('filters streets by shop_id (street → city → region → shop)', function () {
    $admin = User::factory()->admin()->create();

    $seed = function (string $region) use ($admin) {
        $city = shopFilterCreateCity($this, $admin, $region);

        return $this->actingAs($admin, 'crm')
            ->postJson('/api/crm/streets', ['city_id' => $city, 'name' => ['uk' => 'Вулиця']])
            ->assertStatus(201)
            ->json('result.id');
    };

    [$shopA, $streetA] = shopFilterTwoShops($this, $admin, 'street', $seed);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/streets?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $streetA);
});

it('filters kitchens by shop_id', function () {
    $admin = User::factory()->admin()->create();

    [$shopA, $kitchenA] = shopFilterTwoShops($this, $admin, 'kitchen', fn (string $region, string $tag) => shopFilterCreateKitchen($this, $admin, $region, 'Кухня '.$tag));

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/kitchens?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $kitchenA);
});

it('filters zones by shop_id (zone → kitchen → region → shop)', function () {
    $admin = User::factory()->admin()->create();

    $seed = function (string $region, string $tag) use ($admin) {
        $kitchen = shopFilterCreateKitchen($this, $admin, $region, 'Кухня '.$tag);

        return $this->actingAs($admin, 'crm')
            ->postJson('/api/crm/zones', [
                'kitchen_id' => $kitchen,
                'name' => 'Зона '.$tag,
                'paths' => [[
                    ['lat' => 50.45, 'lng' => 30.52],
                    ['lat' => 50.46, 'lng' => 30.53],
                    ['lat' => 50.44, 'lng' => 30.54],
                ]],
                'delivery_price' => 5000,
                'min_order_amount' => 20000,
            ])
            ->assertStatus(201)
            ->json('result.id');
    };

    [$shopA, $zoneA] = shopFilterTwoShops($this, $admin, 'zone', $seed);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/zones?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $zoneA);
});

it('filters delivery methods by shop_id', function () {
    $admin = User::factory()->admin()->create();

    $seed = fn (string $region, string $tag) => $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/delivery-methods', [
            'region_id' => $region,
            'name' => ['uk' => 'Доставка '.$tag],
            'type' => 'courier',
            'sort_order' => 5,
        ])
        ->assertStatus(201)
        ->json('result.id');

    [$shopA, $dmA] = shopFilterTwoShops($this, $admin, 'dm', $seed);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/delivery-methods?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $dmA);
});

it('filters payment methods by shop_id', function () {
    $admin = User::factory()->admin()->create();

    $seed = fn (string $region, string $tag) => $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/payment-methods', [
            'region_id' => $region,
            'name' => ['uk' => 'Оплата '.$tag],
            'type' => 'cash',
            'checkbox_payment_type' => 'CASH',
            'sort_order' => 5,
        ])
        ->assertStatus(201)
        ->json('result.id');

    [$shopA, $pmA] = shopFilterTwoShops($this, $admin, 'pm', $seed);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/payment-methods?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $pmA);
});

it('returns an empty list for an unknown shop_id', function () {
    $admin = User::factory()->admin()->create();
    $shop = shopFilterCreateShop($this, $admin, 'unknown.example.com');
    $region = shopFilterCreateRegion($this, $admin, $shop);
    shopFilterCreateCity($this, $admin, $region);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/cities?shop_id=01ARZ3NDEKTSV4RRFFQ69G5FAV')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});
