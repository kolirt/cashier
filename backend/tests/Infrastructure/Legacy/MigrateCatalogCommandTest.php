<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * These tests drive the `legacy:migrate-catalog` command end-to-end against a
 * throwaway sqlite "legacy" connection standing in for an old brand database
 * (origami-shaped columns), transforming its rows into the new region-scoped
 * catalog and asserting idempotency + dry-run.
 */

function migrateShop(mixed $test, User $admin, string $domain): string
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

function migrateRegion(mixed $test, User $admin, string $shopId): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => ['uk' => 'Львів'],
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function seedLegacyCatalog(): void
{
    config(['database.connections.legacy_test' => [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
        'foreign_key_constraints' => false,
    ]]);

    $schema = Schema::connection('legacy_test');

    $schema->create('categories', function ($table): void {
        $table->integer('id');
        $table->string('name');
        $table->integer('sort_order')->nullable();
        $table->boolean('active')->default(true);
    });

    $schema->create('options', function ($table): void {
        $table->integer('id');
        $table->string('name');
        $table->integer('sort_order')->nullable();
        $table->boolean('active')->default(true);
    });

    $schema->create('ingredients', function ($table): void {
        $table->integer('id');
        $table->string('frontpad_id')->nullable();
        $table->string('name');
        $table->integer('sort_order')->nullable();
        $table->boolean('active')->default(true);
    });

    $schema->create('products', function ($table): void {
        $table->integer('id');
        $table->string('name');
        $table->text('description')->nullable();
        $table->integer('sort_order')->nullable();
        $table->boolean('active')->default(true);
        $table->integer('category_id')->nullable();
    });

    $schema->create('product_variations', function ($table): void {
        $table->integer('id');
        $table->string('frontpad_id')->nullable();
        $table->decimal('price', 8, 2)->default(0);
        $table->decimal('weight', 8, 2)->nullable();
        $table->integer('pcs')->nullable();
        $table->integer('product_id');
        $table->integer('sort_order')->nullable();
        $table->boolean('active')->default(true);
    });

    $legacy = DB::connection('legacy_test');
    $legacy->table('categories')->insert(['id' => 1, 'name' => 'Піца', 'sort_order' => 2, 'active' => true]);
    $legacy->table('options')->insert(['id' => 1, 'name' => 'Соус', 'sort_order' => 0, 'active' => true]);
    $legacy->table('ingredients')->insert(['id' => 1, 'frontpad_id' => '12', 'name' => 'Сир', 'sort_order' => 1, 'active' => true]);
    $legacy->table('products')->insert(['id' => 1, 'name' => 'Баварська', 'description' => 'ковбаски', 'sort_order' => 5, 'active' => true, 'category_id' => 1]);
    $legacy->table('product_variations')->insert(['id' => 1, 'frontpad_id' => '85', 'price' => 114.00, 'weight' => 440.00, 'pcs' => null, 'product_id' => 1, 'sort_order' => 1, 'active' => true]);
}

it('migrates a legacy catalog into the target region', function () {
    $admin = User::factory()->admin()->create();
    $shop = migrateShop($this, $admin, 'catalog.example.com');
    $region = migrateRegion($this, $admin, $shop);

    seedLegacyCatalog();

    $this->artisan('legacy:migrate-catalog', ['connection' => 'legacy_test', 'region_id' => $region])
        ->assertSuccessful();

    expect(DB::table('categories')->count())->toBe(1)
        ->and(DB::table('options')->count())->toBe(1)
        ->and(DB::table('ingredients')->count())->toBe(1)
        ->and(DB::table('products')->count())->toBe(1)
        ->and(DB::table('product_variations')->count())->toBe(1);

    // Name wrapped into the shop's default locale (uk).
    expect(json_decode((string) DB::table('categories')->value('name'), true))->toBe(['uk' => 'Піца']);

    // Decimal price coerced to integer cents.
    expect((int) DB::table('product_variations')->value('price'))->toBe(11400);

    // frontpad_id string coerced to int; product linked to its category.
    expect((int) DB::table('product_variations')->value('frontpad_id'))->toBe(85)
        ->and(DB::table('products')->value('category_id'))->not->toBeNull();

    // Every migrated row is recorded in the idempotency map.
    expect(DB::table('legacy_migration_map')->count())->toBe(5);
});

it('is idempotent on a second run', function () {
    $admin = User::factory()->admin()->create();
    $shop = migrateShop($this, $admin, 'idem.example.com');
    $region = migrateRegion($this, $admin, $shop);

    seedLegacyCatalog();

    $this->artisan('legacy:migrate-catalog', ['connection' => 'legacy_test', 'region_id' => $region])->assertSuccessful();
    $this->artisan('legacy:migrate-catalog', ['connection' => 'legacy_test', 'region_id' => $region])->assertSuccessful();

    expect(DB::table('categories')->count())->toBe(1)
        ->and(DB::table('products')->count())->toBe(1)
        ->and(DB::table('product_variations')->count())->toBe(1)
        ->and(DB::table('legacy_migration_map')->count())->toBe(5);
});

it('writes nothing on a dry run', function () {
    $admin = User::factory()->admin()->create();
    $shop = migrateShop($this, $admin, 'dry.example.com');
    $region = migrateRegion($this, $admin, $shop);

    seedLegacyCatalog();

    $this->artisan('legacy:migrate-catalog', ['connection' => 'legacy_test', 'region_id' => $region, '--dry-run' => true])
        ->assertSuccessful();

    expect(DB::table('categories')->count())->toBe(0)
        ->and(DB::table('products')->count())->toBe(0)
        ->and(DB::table('product_variations')->count())->toBe(0)
        ->and(DB::table('legacy_migration_map')->count())->toBe(0);
});

it('fails when the target region does not exist', function () {
    seedLegacyCatalog();

    $this->artisan('legacy:migrate-catalog', ['connection' => 'legacy_test', 'region_id' => Ulid::generate()->getValueAsString()])
        ->assertFailed();
});
