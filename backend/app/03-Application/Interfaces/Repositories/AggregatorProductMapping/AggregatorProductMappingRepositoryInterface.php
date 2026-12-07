<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\AggregatorProductMapping;

use App\Domain\Aggregators\Entities\AggregatorProductMapping\AggregatorProductMapping;
use App\Domain\Aggregators\Entities\AggregatorProductMapping\ValueObjects\AggregatorProductMappingId;
use App\Domain\Aggregators\Enums\AggregatorType;
use App\Domain\Aggregators\ValueObjects\ExternalCode;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;

interface AggregatorProductMappingRepositoryInterface
{
    public function find(AggregatorProductMappingId $id): ?AggregatorProductMapping;

    public function findByExternalCode(
        AggregatorType $aggregator,
        ShopId $shopId,
        ExternalCode $externalCode,
    ): ?AggregatorProductMapping;

    public function existsByExternalCode(
        AggregatorType $aggregator,
        ShopId $shopId,
        ExternalCode $externalCode,
        ?AggregatorProductMappingId $except = null,
    ): bool;

    /** @return list<AggregatorProductMapping> */
    public function listForShop(AggregatorType $aggregator, ShopId $shopId): array;

    public function save(AggregatorProductMapping $mapping): void;

    public function delete(AggregatorProductMappingId $id): void;
}
