<?php

declare(strict_types=1);

namespace App\Domain\Aggregators\Entities\AggregatorProductMapping;

use App\Domain\Aggregators\Entities\AggregatorProductMapping\ValueObjects\AggregatorProductMappingId;
use App\Domain\Aggregators\Enums\AggregatorType;
use App\Domain\Aggregators\ValueObjects\ExternalCode;
use App\Domain\Aggregators\ValueObjects\FrontpadCode;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\Entities\Entity;
use DateTimeImmutable;
use DomainException;

/**
 * Maps an aggregator's external product/attribute code (scoped to a shop) to an
 * internal target: either a catalog {@see ProductVariationId} (the order line
 * gets that variation, and Frontpad routing follows the variation's article) or
 * a direct Frontpad code override. When neither is set the transform falls back
 * to the shop's default product code.
 */
final class AggregatorProductMapping extends Entity
{
    public function __construct(
        protected AggregatorProductMappingId $id,
        protected AggregatorType $aggregator,
        protected ShopId $shopId,
        protected ExternalCode $externalCode,
        protected ?ProductVariationId $productVariationId,
        protected ?FrontpadCode $frontpadCode,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function create(
        AggregatorType $aggregator,
        ShopId $shopId,
        ExternalCode $externalCode,
        ?ProductVariationId $productVariationId,
        ?FrontpadCode $frontpadCode,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: AggregatorProductMappingId::generate(),
            aggregator: $aggregator,
            shopId: $shopId,
            externalCode: $externalCode,
            productVariationId: $productVariationId,
            frontpadCode: $frontpadCode,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->guard();
        $entity->markAsCreated();

        return $entity;
    }

    public function guard(): void
    {
        if (!is_null($this->productVariationId) && !is_null($this->frontpadCode)) {
            throw new DomainException('Мапінг не може одночасно вказувати на варіацію та код Frontpad.');
        }
    }

    public function retarget(?ProductVariationId $productVariationId, ?FrontpadCode $frontpadCode): void
    {
        $this->changeProductVariationId($productVariationId);
        $this->changeFrontpadCode($frontpadCode);
        $this->guard();
    }

    protected function changeable(): array
    {
        return ['productVariationId', 'frontpadCode'];
    }
}
