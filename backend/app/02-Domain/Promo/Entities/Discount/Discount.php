<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Discount;

use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\Promo\Entities\Discount\Traits\DiscountGuards;
use App\Domain\Promo\Entities\Discount\ValueObjects\DiscountId;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\Promo\ValueObjects\Quantity;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

/**
 * A fixed promotional price for a product variation inside an optional date
 * window, with an optional per-order discounted-units cap.
 */
final class Discount extends Entity
{
    use DiscountGuards;

    public function __construct(
        protected DiscountId $id,
        protected RegionId $regionId,
        protected ProductVariationId $productVariationId,
        protected Cents $price,
        protected ?DateTimeImmutable $startAt,
        protected ?DateTimeImmutable $endAt,
        protected ?Quantity $quantity,
        protected IsActive $isActive,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function create(
        RegionId $regionId,
        ProductVariationId $productVariationId,
        Cents $price,
        ?DateTimeImmutable $startAt,
        ?DateTimeImmutable $endAt,
        ?Quantity $quantity,
        IsActive $isActive,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: DiscountId::generate(),
            regionId: $regionId,
            productVariationId: $productVariationId,
            price: $price,
            startAt: $startAt,
            endAt: $endAt,
            quantity: $quantity,
            isActive: $isActive,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->guard();
        $entity->markAsCreated();

        return $entity;
    }

    /**
     * The discount applies at the moment when it is active and the moment is
     * inside the (half-open on absence) date window.
     */
    public function isApplicableAt(DateTimeImmutable $moment): bool
    {
        if (!$this->isActive->getValue()) {
            return false;
        }

        if (!is_null($this->startAt) && $moment < $this->startAt) {
            return false;
        }

        if (!is_null($this->endAt) && $moment > $this->endAt) {
            return false;
        }

        return true;
    }

    protected function changeable(): array
    {
        return ['price', 'startAt', 'endAt', 'quantity', 'isActive'];
    }
}
