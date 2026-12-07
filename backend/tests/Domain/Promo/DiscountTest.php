<?php

declare(strict_types=1);

use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\Promo\Entities\Discount\Contexts\DiscountCrmContext;
use App\Domain\Promo\Entities\Discount\Discount;
use App\Domain\Promo\Entities\Discount\Events\DiscountWasCreated;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\Promo\ValueObjects\Quantity;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;

function makeFixedDiscount(?DateTimeImmutable $startAt = null, ?DateTimeImmutable $endAt = null): Discount
{
    return Discount::create(
        regionId: RegionId::generate(),
        productVariationId: ProductVariationId::generate(),
        price: Cents::fromInt(10000),
        startAt: $startAt,
        endAt: $endAt,
        quantity: Quantity::fromInt(5),
        isActive: IsActive::fromBool(true),
    );
}

it('creates a fixed-price discount and records the event through the context', function () {
    $discount = DiscountCrmContext::create(
        regionId: RegionId::generate(),
        productVariationId: ProductVariationId::generate(),
        price: Cents::fromInt(9900),
        startAt: null,
        endAt: null,
        quantity: null,
        isActive: IsActive::fromBool(true),
    )->getDiscount();

    expect($discount->releaseEvents()[0])->toBeInstanceOf(DiscountWasCreated::class)
        ->and($discount->getPrice()->getValue())->toBe(9900);
});

it('rejects an unordered date window', function () {
    makeFixedDiscount(new DateTimeImmutable('2026-07-10'), new DateTimeImmutable('2026-07-01'));
})->throws(DomainException::class);

it('is applicable only inside the window and while active', function () {
    $discount = makeFixedDiscount(
        new DateTimeImmutable('2026-07-01 00:00:00'),
        new DateTimeImmutable('2026-07-02 00:00:00'),
    );

    expect($discount->isApplicableAt(new DateTimeImmutable('2026-07-01 12:00:00')))->toBeTrue()
        ->and($discount->isApplicableAt(new DateTimeImmutable('2026-06-30 12:00:00')))->toBeFalse()
        ->and($discount->isApplicableAt(new DateTimeImmutable('2026-07-03 12:00:00')))->toBeFalse();

    (new DiscountCrmContext($discount))->setActive(IsActive::fromBool(false));

    expect($discount->isApplicableAt(new DateTimeImmutable('2026-07-01 12:00:00')))->toBeFalse();
});
