<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\Shared;

use App\Domain\Promo\Entities\Discount\Discount;
use App\Shared\DTOs\DtoResponse;

final readonly class DiscountResponse extends DtoResponse
{
    public function __construct(
        public string $id,
        public string $regionId,
        public string $productVariationId,
        public int $price,
        public ?string $startAt,
        public ?string $endAt,
        public ?int $quantity,
        public bool $isActive,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(Discount $discount): self
    {
        return new self(
            id: $discount->getId()->getValueAsString(),
            regionId: $discount->getRegionId()->getValueAsString(),
            productVariationId: $discount->getProductVariationId()->getValueAsString(),
            price: $discount->getPrice()->getValue(),
            startAt: $discount->getStartAt()?->format('c'),
            endAt: $discount->getEndAt()?->format('c'),
            quantity: $discount->getQuantity()?->getValue(),
            isActive: $discount->getIsActive()->getValue(),
            createdAt: $discount->getCreatedAt()->format('c'),
            updatedAt: $discount->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'region_id' => $this->regionId,
            'product_variation_id' => $this->productVariationId,
            'price' => $this->price,
            'start_at' => $this->startAt,
            'end_at' => $this->endAt,
            'quantity' => $this->quantity,
            'is_active' => $this->isActive,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
