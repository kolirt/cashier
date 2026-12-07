<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Domain\Catalog\Entities\Product\Product;
use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use Illuminate\Support\Facades\DB;

final class EloquentProductRepository extends EloquentRepository implements ProductRepositoryInterface
{
    public function find(ProductId $id): ?Product
    {
        /** @var ProductModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function save(Product $product): void
    {
        if ($product->isCreated()) {
            ProductModel::query()->create([
                'id' => $product->getId()->getValueAsBinary(),
                'region_id' => $product->getRegionId()->getValueAsBinary(),
                'category_id' => $product->getCategoryId()?->getValueAsBinary(),
                'name' => $product->getName()->toArray(),
                'description' => $product->getDescription()?->toArray(),
                'is_active' => $product->getIsActive()->getValue(),
                'sort_order' => $product->getSortOrder()->getValue(),
            ]);
        } elseif ($product->isDirty()) {
            ProductModel::query()
                ->where('id', $product->getId()->getValueAsBinary())
                ->update($this->onlyDirty($product, [
                    'name' => ['name' => json_encode($product->getName()->toArray(), JSON_UNESCAPED_UNICODE)],
                    'description' => [
                        'description' => is_null($product->getDescription())
                            ? null
                            : json_encode($product->getDescription()->toArray(), JSON_UNESCAPED_UNICODE),
                    ],
                    'categoryId' => ['category_id' => $product->getCategoryId()?->getValueAsBinary()],
                    'isActive' => ['is_active' => $product->getIsActive()->getValue()],
                    'sortOrder' => ['sort_order' => $product->getSortOrder()->getValue()],
                ]));
        }

        $this->syncPivots($product);

        $product->markAsPersisted();
    }

    public function delete(ProductId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return ProductModel::class;
    }

    private function syncPivots(Product $product): void
    {
        $productId = $product->getId()->getValueAsBinary();

        DB::table('product_tag')->where('product_id', $productId)->delete();

        foreach ($product->getTagIds() as $tagId) {
            DB::table('product_tag')->insert([
                'product_id' => $productId,
                'tag_id' => $tagId->getValueAsBinary(),
            ]);
        }

        DB::table('product_ingredient')->where('product_id', $productId)->delete();

        foreach ($product->getIngredientIds() as $ingredientId) {
            DB::table('product_ingredient')->insert([
                'product_id' => $productId,
                'ingredient_id' => $ingredientId->getValueAsBinary(),
            ]);
        }

        DB::table('product_option')->where('product_id', $productId)->delete();

        foreach ($product->getOptionIds() as $optionId) {
            DB::table('product_option')->insert([
                'product_id' => $productId,
                'option_id' => $optionId->getValueAsBinary(),
            ]);
        }
    }
}
