<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\ProductVariation;

use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Catalog\Entities\ProductVariation\Traits\ProductVariationGuards;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\Catalog\ValueObjects\Cents;
use App\Domain\Catalog\ValueObjects\ExternalCodes;
use App\Domain\Catalog\ValueObjects\FrontpadId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\Quantity;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\Catalog\ValueObjects\Weight;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

final class ProductVariation extends Entity
{
    use ProductVariationGuards;

    public function __construct(
        protected ProductVariationId $id,
        protected ProductId $productId,
        protected ?FrontpadId $frontpadId,
        protected ?ExternalCodes $externalCodes,
        protected Cents $price,
        protected ?Weight $weight,
        protected ?Quantity $quantity,
        protected IsActive $isActive,
        protected SortOrder $sortOrder,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function create(
        ProductId $productId,
        ?FrontpadId $frontpadId,
        ?ExternalCodes $externalCodes,
        Cents $price,
        ?Weight $weight,
        ?Quantity $quantity,
        IsActive $isActive,
        SortOrder $sortOrder,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: ProductVariationId::generate(),
            productId: $productId,
            frontpadId: $frontpadId,
            externalCodes: $externalCodes,
            price: $price,
            weight: $weight,
            quantity: $quantity,
            isActive: $isActive,
            sortOrder: $sortOrder,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->guard();
        $entity->markAsCreated();

        return $entity;
    }

    protected function changeable(): array
    {
        return ['frontpadId', 'externalCodes', 'price', 'weight', 'quantity', 'isActive', 'sortOrder'];
    }
}
