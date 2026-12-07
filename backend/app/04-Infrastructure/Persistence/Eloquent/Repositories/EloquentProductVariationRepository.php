<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Domain\Catalog\Entities\ProductVariation\ProductVariation;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\ProductVariationModel;

final class EloquentProductVariationRepository extends EloquentRepository implements ProductVariationRepositoryInterface
{
    public function find(ProductVariationId $id): ?ProductVariation
    {
        /** @var ProductVariationModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function save(ProductVariation $productVariation): void
    {
        if ($productVariation->isCreated()) {
            ProductVariationModel::query()->create([
                'id' => $productVariation->getId()->getValueAsBinary(),
                'product_id' => $productVariation->getProductId()->getValueAsBinary(),
                'frontpad_id' => $productVariation->getFrontpadId()?->getValue(),
                'external_codes' => $productVariation->getExternalCodes()?->toArray(),
                'price' => $productVariation->getPrice()->getValue(),
                'weight' => $productVariation->getWeight()?->getValue(),
                'quantity' => $productVariation->getQuantity()?->getValue(),
                'is_active' => $productVariation->getIsActive()->getValue(),
                'sort_order' => $productVariation->getSortOrder()->getValue(),
            ]);
        } elseif ($productVariation->isDirty()) {
            ProductVariationModel::query()
                ->where('id', $productVariation->getId()->getValueAsBinary())
                ->update($this->onlyDirty($productVariation, [
                    'isActive' => ['is_active' => $productVariation->getIsActive()->getValue()],
                    'sortOrder' => ['sort_order' => $productVariation->getSortOrder()->getValue()],
                    'price' => ['price' => $productVariation->getPrice()->getValue()],
                    'weight' => ['weight' => $productVariation->getWeight()?->getValue()],
                    'quantity' => ['quantity' => $productVariation->getQuantity()?->getValue()],
                    'frontpadId' => ['frontpad_id' => $productVariation->getFrontpadId()?->getValue()],
                    'externalCodes' => [
                        'external_codes' => is_null($productVariation->getExternalCodes())
                            ? null
                            : json_encode($productVariation->getExternalCodes()->toArray(), JSON_UNESCAPED_UNICODE),
                    ],
                ]));
        }

        $productVariation->markAsPersisted();
    }

    public function delete(ProductVariationId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return ProductVariationModel::class;
    }
}
