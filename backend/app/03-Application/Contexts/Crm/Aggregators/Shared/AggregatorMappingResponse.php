<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Aggregators\Shared;

use App\Domain\Aggregators\Entities\AggregatorProductMapping\AggregatorProductMapping;
use App\Shared\DTOs\DtoResponse;

final readonly class AggregatorMappingResponse extends DtoResponse
{
    public function __construct(
        public string $id,
        public string $aggregator,
        public string $shopId,
        public string $externalCode,
        public ?string $productVariationId,
        public ?string $frontpadCode,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(AggregatorProductMapping $mapping): self
    {
        return new self(
            id: $mapping->getId()->getValueAsString(),
            aggregator: $mapping->getAggregator()->getValue(),
            shopId: $mapping->getShopId()->getValueAsString(),
            externalCode: $mapping->getExternalCode()->getValue(),
            productVariationId: $mapping->getProductVariationId()?->getValueAsString(),
            frontpadCode: $mapping->getFrontpadCode()?->getValue(),
            createdAt: $mapping->getCreatedAt()->format('c'),
            updatedAt: $mapping->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'aggregator' => $this->aggregator,
            'shop_id' => $this->shopId,
            'external_code' => $this->externalCode,
            'product_variation_id' => $this->productVariationId,
            'frontpad_code' => $this->frontpadCode,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}
