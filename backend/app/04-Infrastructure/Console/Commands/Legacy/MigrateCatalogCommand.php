<?php

declare(strict_types=1);

namespace App\Infrastructure\Console\Commands\Legacy;

use App\Application\Interfaces\Repositories\Category\CategoryRepositoryInterface;
use App\Application\Interfaces\Repositories\Ingredient\IngredientRepositoryInterface;
use App\Application\Interfaces\Repositories\Option\OptionRepositoryInterface;
use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Catalog\Entities\Category\Contexts\CategoryCrmContext;
use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Catalog\Entities\Ingredient\Contexts\IngredientCrmContext;
use App\Domain\Catalog\Entities\Option\Contexts\OptionCrmContext;
use App\Domain\Catalog\Entities\Product\Contexts\ProductCrmContext;
use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Catalog\Entities\ProductVariation\Contexts\ProductVariationCrmContext;
use App\Domain\Catalog\ValueObjects\Cents;
use App\Domain\Catalog\ValueObjects\FrontpadId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\Quantity;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\Catalog\ValueObjects\Weight;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\ValueObjects\TranslatableString;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migrates an old single-brand catalog (categories, options, ingredients,
 * products and their variations) from a legacy connection into ONE target
 * region of the new multi-tenant catalog.
 *
 * The region argument determines both the scope (catalog entities are
 * region-bound) and — via the region's shop — the default locale used to wrap
 * legacy plain strings into `TranslatableString`s.
 *
 * Idempotent: every migrated row is recorded in `legacy_migration_map`; a
 * second run skips rows that already have a mapping. `--dry-run` reports what
 * would be created without writing anything.
 *
 * NOTE: product ↔ ingredient/option links are intentionally NOT wired. In the
 * old schema those relations live at the product-variation level, which does
 * not map cleanly onto the new product-level id lists; ingredients and options
 * are still migrated as standalone region-scoped catalog entities.
 */
final class MigrateCatalogCommand extends LegacyMigrationCommand
{
    protected $signature = 'legacy:migrate-catalog {connection} {region_id} {--dry-run}';

    protected $description = 'Migrate a legacy catalog (categories/options/ingredients/products/variations) into a target region';

    public function handle(
        RegionRepositoryInterface $regions,
        ShopRepositoryInterface $shops,
        CategoryRepositoryInterface $categories,
        OptionRepositoryInterface $options,
        IngredientRepositoryInterface $ingredients,
        ProductRepositoryInterface $products,
        ProductVariationRepositoryInterface $variations,
        TransactionInterface $transaction,
    ): int {
        $connection = (string) $this->argument('connection');
        $regionIdRaw = (string) $this->argument('region_id');

        if (!$this->assertConnectionConfigured($connection)) {
            return self::FAILURE;
        }

        $region = $regions->find(RegionId::fromString($regionIdRaw));

        if (is_null($region)) {
            $this->error(sprintf('Region "%s" was not found in the new system.', $regionIdRaw));

            return self::FAILURE;
        }

        $shop = $shops->find($region->getShopId());

        if (is_null($shop)) {
            $this->error('The target region has no owning shop.');

            return self::FAILURE;
        }

        $regionId = $region->getId();
        $locale = $shop->getLanguages()->default();
        $schema = Schema::connection($connection);

        if ($this->isDryRun()) {
            $this->warn('DRY RUN — no changes will be written.');
        }

        $stats = [
            'category' => 0,
            'option' => 0,
            'ingredient' => 0,
            'product' => 0,
            'product_variation' => 0,
            'skipped' => 0,
        ];

        // ---- Categories -----------------------------------------------------
        if ($schema->hasTable('categories')) {
            $activeColumn = $this->activeColumn($schema, 'categories');

            foreach ($this->rows($connection, 'categories') as $row) {
                if (!is_null($this->lookup($connection, 'category', $row->id))) {
                    $stats['skipped']++;

                    continue;
                }

                $category = CategoryCrmContext::create(
                    regionId: $regionId,
                    name: TranslatableString::fromArray([$locale => (string) $row->name]),
                    isActive: IsActive::fromBool($row->{$activeColumn} ?? true),
                    sortOrder: SortOrder::fromInt($row->sort_order ?? 0),
                )->getCategory();

                $this->persist($transaction, fn () => $categories->save($category));
                $this->remember($connection, 'category', $row->id, $category->getId()->getValueAsString());
                $stats['category']++;
            }
        }

        // ---- Options --------------------------------------------------------
        if ($schema->hasTable('options')) {
            $activeColumn = $this->activeColumn($schema, 'options');

            foreach ($this->rows($connection, 'options') as $row) {
                if (!is_null($this->lookup($connection, 'option', $row->id))) {
                    $stats['skipped']++;

                    continue;
                }

                $option = OptionCrmContext::create(
                    regionId: $regionId,
                    name: TranslatableString::fromArray([$locale => (string) $row->name]),
                    isActive: IsActive::fromBool($row->{$activeColumn} ?? true),
                    sortOrder: SortOrder::fromInt($row->sort_order ?? 0),
                )->getOption();

                $this->persist($transaction, fn () => $options->save($option));
                $this->remember($connection, 'option', $row->id, $option->getId()->getValueAsString());
                $stats['option']++;
            }
        }

        // ---- Ingredients ----------------------------------------------------
        if ($schema->hasTable('ingredients')) {
            $activeColumn = $this->activeColumn($schema, 'ingredients');

            foreach ($this->rows($connection, 'ingredients') as $row) {
                if (!is_null($this->lookup($connection, 'ingredient', $row->id))) {
                    $stats['skipped']++;

                    continue;
                }

                $ingredient = IngredientCrmContext::create(
                    regionId: $regionId,
                    frontpadId: $this->frontpadId($row->frontpad_id ?? null),
                    externalCodes: null,
                    name: TranslatableString::fromArray([$locale => (string) $row->name]),
                    isActive: IsActive::fromBool($row->{$activeColumn} ?? true),
                    sortOrder: SortOrder::fromInt($row->sort_order ?? 0),
                )->getIngredient();

                $this->persist($transaction, fn () => $ingredients->save($ingredient));
                $this->remember($connection, 'ingredient', $row->id, $ingredient->getId()->getValueAsString());
                $stats['ingredient']++;
            }
        }

        // ---- Products -------------------------------------------------------
        if ($schema->hasTable('products')) {
            $activeColumn = $this->activeColumn($schema, 'products');
            $hasCategory = $schema->hasColumn('products', 'category_id');
            $hasDescription = $schema->hasColumn('products', 'description');

            foreach ($this->rows($connection, 'products') as $row) {
                if (!is_null($this->lookup($connection, 'product', $row->id))) {
                    $stats['skipped']++;

                    continue;
                }

                $categoryId = null;

                if ($hasCategory && !is_null($row->category_id)) {
                    $mappedCategory = $this->lookup($connection, 'category', $row->category_id);

                    if (!is_null($mappedCategory)) {
                        $categoryId = CategoryId::fromString($mappedCategory);
                    }
                }

                $description = null;

                if ($hasDescription && !is_null($row->description) && trim((string) $row->description) !== '') {
                    $description = TranslatableString::fromArray([$locale => (string) $row->description]);
                }

                $product = ProductCrmContext::create(
                    regionId: $regionId,
                    categoryId: $categoryId,
                    name: TranslatableString::fromArray([$locale => (string) $row->name]),
                    description: $description,
                    isActive: IsActive::fromBool($row->{$activeColumn} ?? true),
                    sortOrder: SortOrder::fromInt($row->sort_order ?? 0),
                    tagIds: [],
                    ingredientIds: [],
                    optionIds: [],
                )->getProduct();

                $this->persist($transaction, fn () => $products->save($product));
                $this->remember($connection, 'product', $row->id, $product->getId()->getValueAsString());
                $stats['product']++;
            }
        }

        // ---- Product variations ---------------------------------------------
        if ($schema->hasTable('product_variations')) {
            $activeColumn = $this->activeColumn($schema, 'product_variations');
            $hasWeight = $schema->hasColumn('product_variations', 'weight');
            $hasPcs = $schema->hasColumn('product_variations', 'pcs');

            foreach ($this->rows($connection, 'product_variations') as $row) {
                if (!is_null($this->lookup($connection, 'product_variation', $row->id))) {
                    $stats['skipped']++;

                    continue;
                }

                $mappedProduct = $this->lookup($connection, 'product', $row->product_id);

                if (is_null($mappedProduct)) {
                    // Parent product was not migrated (missing/inactive) — skip.
                    $stats['skipped']++;

                    continue;
                }

                $variation = ProductVariationCrmContext::create(
                    productId: ProductId::fromString($mappedProduct),
                    frontpadId: $this->frontpadId($row->frontpad_id ?? null),
                    externalCodes: null,
                    price: Cents::fromInt((int) round(((float) ($row->price ?? 0)) * 100)),
                    weight: $hasWeight && !is_null($row->weight) ? Weight::fromInt((int) round((float) $row->weight)) : null,
                    quantity: $hasPcs && !is_null($row->pcs) ? Quantity::fromInt((int) $row->pcs) : null,
                    isActive: IsActive::fromBool($row->{$activeColumn} ?? true),
                    sortOrder: SortOrder::fromInt($row->sort_order ?? 0),
                )->getProductVariation();

                $this->persist($transaction, fn () => $variations->save($variation));
                $this->remember($connection, 'product_variation', $row->id, $variation->getId()->getValueAsString());
                $stats['product_variation']++;
            }
        }

        $this->info(sprintf(
            'Catalog migrated from "%s" into region %s (locale=%s).%s categories=%d options=%d ingredients=%d products=%d variations=%d skipped=%d',
            $connection,
            $regionId->getValueAsString(),
            $locale,
            $this->isDryRun() ? ' [dry-run]' : '',
            $stats['category'],
            $stats['option'],
            $stats['ingredient'],
            $stats['product'],
            $stats['product_variation'],
            $stats['skipped'],
        ));

        return self::SUCCESS;
    }

    /**
     * @return iterable<object>
     */
    private function rows(string $connection, string $table): iterable
    {
        return DB::connection($connection)
            ->table($table)
            ->orderBy('id')
            ->cursor();
    }

    /**
     * Resolve a running-in-a-transaction persist for real runs; a no-op on dry
     * runs so nothing is written.
     */
    private function persist(TransactionInterface $transaction, callable $callback): void
    {
        if ($this->isDryRun()) {
            return;
        }

        $transaction->execute($callback);
    }

    /**
     * Legacy `frontpad_id` may be an int, a numeric string or empty — coerce to
     * a FrontpadId only when it is a real non-negative integer.
     */
    private function frontpadId(mixed $raw): ?FrontpadId
    {
        if (is_null($raw) || $raw === '' || !is_numeric($raw)) {
            return null;
        }

        return FrontpadId::fromInt((int) $raw);
    }

    private function activeColumn(Builder $schema, string $table): string
    {
        return $schema->hasColumn($table, 'active') ? 'active' : 'is_active';
    }
}
