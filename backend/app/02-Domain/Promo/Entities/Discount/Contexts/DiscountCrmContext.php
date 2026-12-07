<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Discount\Contexts;

use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\Promo\Entities\Discount\Discount;
use App\Domain\Promo\Entities\Discount\Events\DiscountWasCreated;
use App\Domain\Promo\Entities\Discount\Events\DiscountWasDeleted;
use App\Domain\Promo\Entities\Discount\Events\DiscountWasUpdated;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\Promo\ValueObjects\Quantity;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use DateTimeImmutable;

final readonly class DiscountCrmContext
{
    public function __construct(
        private Discount $discount,
    ) {}

    public static function create(
        RegionId $regionId,
        ProductVariationId $productVariationId,
        Cents $price,
        ?DateTimeImmutable $startAt,
        ?DateTimeImmutable $endAt,
        ?Quantity $quantity,
        IsActive $isActive,
    ): self {
        $discount = Discount::create(
            regionId: $regionId,
            productVariationId: $productVariationId,
            price: $price,
            startAt: $startAt,
            endAt: $endAt,
            quantity: $quantity,
            isActive: $isActive,
        );

        $discount->recordEvent(new DiscountWasCreated($discount));

        return new self($discount);
    }

    public function reprice(Cents $price): self
    {
        $this->discount->changePrice($price);

        return $this;
    }

    public function rewindow(?DateTimeImmutable $startAt, ?DateTimeImmutable $endAt): self
    {
        $this->discount->changeStartAt($startAt);
        $this->discount->changeEndAt($endAt);
        $this->discount->guard();

        return $this;
    }

    public function requantity(?Quantity $quantity): self
    {
        $this->discount->changeQuantity($quantity);

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->discount->changeIsActive($isActive);

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->discount->recordEvent(new DiscountWasUpdated($this->discount));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->discount->recordEvent(new DiscountWasDeleted($this->discount->getId()));

        return $this;
    }

    public function getDiscount(): Discount
    {
        return $this->discount;
    }
}
