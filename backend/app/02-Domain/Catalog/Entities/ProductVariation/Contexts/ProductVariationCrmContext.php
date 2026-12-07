<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\ProductVariation\Contexts;

use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Catalog\Entities\ProductVariation\Events\ProductVariationWasCreated;
use App\Domain\Catalog\Entities\ProductVariation\Events\ProductVariationWasDeleted;
use App\Domain\Catalog\Entities\ProductVariation\Events\ProductVariationWasUpdated;
use App\Domain\Catalog\Entities\ProductVariation\ProductVariation;
use App\Domain\Catalog\ValueObjects\Cents;
use App\Domain\Catalog\ValueObjects\ExternalCodes;
use App\Domain\Catalog\ValueObjects\FrontpadId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\Quantity;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\Catalog\ValueObjects\Weight;

final readonly class ProductVariationCrmContext
{
    public function __construct(
        private ProductVariation $productVariation,
    ) {}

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
        $productVariation = ProductVariation::create(
            productId: $productId,
            frontpadId: $frontpadId,
            externalCodes: $externalCodes,
            price: $price,
            weight: $weight,
            quantity: $quantity,
            isActive: $isActive,
            sortOrder: $sortOrder,
        );

        $productVariation->recordEvent(new ProductVariationWasCreated($productVariation));

        return new self($productVariation);
    }

    public function reprice(Cents $price): self
    {
        $this->productVariation->changePrice($price);

        return $this;
    }

    public function setWeight(?Weight $weight): self
    {
        $this->productVariation->changeWeight($weight);

        return $this;
    }

    public function setQuantity(?Quantity $quantity): self
    {
        $this->productVariation->changeQuantity($quantity);

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->productVariation->changeIsActive($isActive);

        return $this;
    }

    public function reorder(SortOrder $sortOrder): self
    {
        $this->productVariation->changeSortOrder($sortOrder);

        return $this;
    }

    public function setFrontpadId(?FrontpadId $frontpadId): self
    {
        $this->productVariation->changeFrontpadId($frontpadId);

        return $this;
    }

    public function setExternalCodes(?ExternalCodes $externalCodes): self
    {
        $this->productVariation->changeExternalCodes($externalCodes);

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->productVariation->recordEvent(new ProductVariationWasUpdated($this->productVariation));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->productVariation->recordEvent(new ProductVariationWasDeleted($this->productVariation->getId()));

        return $this;
    }

    public function getProductVariation(): ProductVariation
    {
        return $this->productVariation;
    }
}
