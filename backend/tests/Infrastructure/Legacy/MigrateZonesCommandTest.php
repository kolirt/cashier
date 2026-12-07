<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Drives `legacy:migrate-zones` against a throwaway sqlite "legacy" connection
 * shaped like origami's `kitchen_areas` table, asserting polygon parsing,
 * idempotency and dry-run behaviour.
 */

function zonesShop(mixed $test, User $admin, string $domain): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/shops', [
            'name' => 'Shop '.$domain,
            'type' => 'web',
            'domain' => $domain,
            'languages' => ['uk'],
            'auth_methods' => ['phone_otp'],
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function zonesRegion(mixed $test, User $admin, string $shopId): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', ['shop_id' => $shopId, 'name' => ['uk' => 'Львів']])
        ->assertStatus(201)
        ->json('result.id');
}

function zonesKitchen(mixed $test, User $admin, string $regionId): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/kitchens', ['region_id' => $regionId, 'name' => 'Кухня'])
        ->assertStatus(201)
        ->json('result.id');
}

function seedLegacyAreas(): void
{
    config(['database.connections.legacy_test' => [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
        'foreign_key_constraints' => false,
    ]]);

    $schema = Schema::connection('legacy_test');

    $schema->create('kitchen_areas', function ($table): void {
        $table->integer('id');
        $table->string('name');
        $table->text('paths')->nullable();
        $table->string('fill_color')->nullable();
        $table->decimal('min_price', 8, 2)->default(0);
        $table->boolean('active')->default(true);
    });

    $validPolygon = json_encode([
        ['lat' => 49.80581, 'lng' => 24.01891],
        ['lat' => 49.80246, 'lng' => 24.01813],
        ['lat' => 49.81163, 'lng' => 24.01955],
        ['lat' => 49.80581, 'lng' => 24.01891],
    ]);

    $brokenPolygon = json_encode([
        ['lat' => 49.80581, 'lng' => 24.01891],
        ['lat' => 49.80246, 'lng' => 24.01813],
    ]);

    $legacy = DB::connection('legacy_test');
    $legacy->table('kitchen_areas')->insert(['id' => 1, 'name' => 'Центр', 'paths' => $validPolygon, 'fill_color' => '#ff8800', 'min_price' => 250.00, 'active' => true]);
    $legacy->table('kitchen_areas')->insert(['id' => 2, 'name' => 'Битий полігон', 'paths' => $brokenPolygon, 'fill_color' => 'notacolor', 'min_price' => 0, 'active' => true]);
}

it('migrates valid legacy polygons and skips broken ones', function () {
    $admin = User::factory()->admin()->create();
    $shop = zonesShop($this, $admin, 'zones.example.com');
    $region = zonesRegion($this, $admin, $shop);
    $kitchen = zonesKitchen($this, $admin, $region);

    seedLegacyAreas();

    $this->artisan('legacy:migrate-zones', ['connection' => 'legacy_test', 'kitchen_id' => $kitchen])
        ->assertSuccessful();

    // Only the valid polygon becomes a zone; the 2-point one is skipped.
    expect(DB::table('zones')->count())->toBe(1)
        ->and(DB::table('legacy_migration_map')->count())->toBe(1);

    $zone = DB::table('zones')->first();

    // Flat legacy point list wrapped into one polygon.
    $paths = json_decode($zone->paths, true);
    expect($paths)->toHaveCount(1)
        ->and($paths[0])->toHaveCount(4)
        ->and($paths[0][0])->toMatchArray(['lat' => 49.80581, 'lng' => 24.01891]);

    // min_price -> integer cents; valid hex colour kept.
    expect((int) $zone->min_order_amount)->toBe(25000)
        ->and($zone->color)->toBe('#ff8800');
});

it('is idempotent on a second run', function () {
    $admin = User::factory()->admin()->create();
    $shop = zonesShop($this, $admin, 'zonesidem.example.com');
    $region = zonesRegion($this, $admin, $shop);
    $kitchen = zonesKitchen($this, $admin, $region);

    seedLegacyAreas();

    $this->artisan('legacy:migrate-zones', ['connection' => 'legacy_test', 'kitchen_id' => $kitchen])->assertSuccessful();
    $this->artisan('legacy:migrate-zones', ['connection' => 'legacy_test', 'kitchen_id' => $kitchen])->assertSuccessful();

    expect(DB::table('zones')->count())->toBe(1)
        ->and(DB::table('legacy_migration_map')->count())->toBe(1);
});

it('writes nothing on a dry run', function () {
    $admin = User::factory()->admin()->create();
    $shop = zonesShop($this, $admin, 'zonesdry.example.com');
    $region = zonesRegion($this, $admin, $shop);
    $kitchen = zonesKitchen($this, $admin, $region);

    seedLegacyAreas();

    $this->artisan('legacy:migrate-zones', ['connection' => 'legacy_test', 'kitchen_id' => $kitchen, '--dry-run' => true])
        ->assertSuccessful();

    expect(DB::table('zones')->count())->toBe(0)
        ->and(DB::table('legacy_migration_map')->count())->toBe(0);
});
