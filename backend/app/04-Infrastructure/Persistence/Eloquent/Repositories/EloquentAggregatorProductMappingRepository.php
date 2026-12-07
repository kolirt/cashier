<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\AggregatorProductMapping\AggregatorProductMappingRepositoryInterface;
use App\Domain\Aggregators\Entities\AggregatorProductMapping\AggregatorProductMapping;
use App\Domain\Aggregators\Entities\AggregatorProductMapping\ValueObjects\AggregatorProductMappingId;
use App\Domain\Aggregators\Enums\AggregatorType;
use App\Domain\Aggregators\ValueObjects\ExternalCode;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\AggregatorProductMappingModel;

final class EloquentAggregatorProductMappingRepository extends EloquentRepository implements AggregatorProductMappingRepositoryInterface
{
    public function find(AggregatorProductMappingId $id): ?AggregatorProductMapping
    {
        /** @var AggregatorProductMappingModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function findByExternalCode(
        AggregatorType $aggregator,
        ShopId $shopId,
        ExternalCode $externalCode,
    ): ?AggregatorProductMapping {
        /** @var AggregatorProductMappingModel|null $model */
        $model = AggregatorProductMappingModel::query()
            ->where('aggregator', $aggregator->getValue())
            ->where('shop_id', $shopId->getValueAsBinary())
            ->where('external_code', $externalCode->getValue())
            ->first();

        return $model?->toEntity();
    }

    public function existsByExternalCode(
        AggregatorType $aggregator,
        ShopId $shopId,
        ExternalCode $externalCode,
        ?AggregatorProductMappingId $except = null,
    ): bool {
        return AggregatorProductMappingModel::query()
            ->where('aggregator', $aggregator->getValue())
            ->where('shop_id', $shopId->getValueAsBinary())
            ->where('external_code', $externalCode->getValue())
            ->when(!is_null($except), fn ($query) => $query->where('id', '!=', $except->getValueAsBinary()))
            ->exists();
    }

    public function listForShop(AggregatorType $aggregator, ShopId $shopId): array
    {
        return AggregatorProductMappingModel::query()
            ->where('aggregator', $aggregator->getValue())
            ->where('shop_id', $shopId->getValueAsBinary())
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (AggregatorProductMappingModel $model) => $model->toEntity())
            ->all();
    }

    public function save(AggregatorProductMapping $mapping): void
    {
        if ($mapping->isCreated()) {
            AggregatorProductMappingModel::query()->create([
                'id' => $mapping->getId()->getValueAsBinary(),
                'aggregator' => $mapping->getAggregator()->getValue(),
                'shop_id' => $mapping->getShopId()->getValueAsBinary(),
                'external_code' => $mapping->getExternalCode()->getValue(),
                'product_variation_id' => $mapping->getProductVariationId()?->getValueAsBinary(),
                'frontpad_code' => $mapping->getFrontpadCode()?->getValue(),
            ]);
        } elseif ($mapping->isDirty()) {
            AggregatorProductMappingModel::query()
                ->where('id', $mapping->getId()->getValueAsBinary())
                ->update($this->onlyDirty($mapping, [
                    'productVariationId' => ['product_variation_id' => $mapping->getProductVariationId()?->getValueAsBinary()],
                    'frontpadCode' => ['frontpad_code' => $mapping->getFrontpadCode()?->getValue()],
                ]));
        }

        $mapping->markAsPersisted();
    }

    public function delete(AggregatorProductMappingId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return AggregatorProductMappingModel::class;
    }
}
