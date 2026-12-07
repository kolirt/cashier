<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\Shared;

use App\Domain\Catalog\Entities\ProductVariation\ProductVariation;
use App\Shared\DTOs\DtoResponse;

final readonly class ProductVariationResponse extends DtoResponse
{
    /**
     * @param  array<string, string>|null  $externalCodes
     */
    public function __construct(
        public string $id,
        public string $productId,
        public ?int $frontpadId,
        public ?array $externalCodes,
        public int $price,
        public ?int $weight,
        public ?int $quantity,
        public bool $isActive,
        public int $sortOrder,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(ProductVariation $productVariation): self
    {
        return new self(
            id: $productVariation->getId()->getValueAsString(),
            productId: $productVariation->getProductId()->getValueAsString(),
            frontpadId: $productVariation->getFrontpadId()?->getValue(),
            externalCodes: $productVariation->getExternalCodes()?->toArray(),
            price: $productVariation->getPrice()->getValue(),
            weight: $productVariation->getWeight()?->getValue(),
            quantity: $productVariation->getQuantity()?->getValue(),
            isActive: $productVariation->getIsActive()->getValue(),
            sortOrder: $productVariation->getSortOrder()->getValue(),
            createdAt: $productVariation->getCreatedAt()->format('c'),
            updatedAt: $productVariation->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->productId,
            'frontpad_id' => $this->frontpadId,
            'external_codes' => is_null($this->externalCodes) ? null : (object) $this->externalCodes,
            'price' => $this->price,
            'weight' => $this->weight,
            'quantity' => $this->quantity,
            'is_active' => $this->isActive,
            'sort_order' => $this->sortOrder,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
