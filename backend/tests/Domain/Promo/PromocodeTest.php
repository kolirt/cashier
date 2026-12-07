<?php

declare(strict_types=1);

use App\Domain\Promo\Entities\Promocode\Enums\PromocodeType;
use App\Domain\Promo\Entities\Promocode\Promocode;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\Flag;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\Promo\ValueObjects\Percent;
use App\Domain\Promo\ValueObjects\PromocodeCode;
use App\Domain\Promo\ValueObjects\UsageLimit;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;

function makePromocodeEntity(
    PromocodeType $type = PromocodeType::OrderDiscount,
    ?Percent $percent = null,
    ?Cents $amount = null,
    ?UsageLimit $limit = null,
    ?DateTimeImmutable $startedAt = null,
    ?DateTimeImmutable $expiredAt = null,
): Promocode {
    return Promocode::create(
        regionId: RegionId::generate(),
        code: PromocodeCode::fromString('WELCOME'),
        type: $type,
        percent: $percent,
        amount: $amount,
        canUsedWithPromotions: Flag::fromBool(false),
        isUsedOnce: Flag::fromBool(false),
        isPersonal: Flag::fromBool(false),
        firstOrderOnly: Flag::fromBool(false),
        minOrderAmount: null,
        maxDiscount: null,
        limit: $limit,
        startedAt: $startedAt,
        expiredAt: $expiredAt,
        productIds: [],
        categoryIds: [],
        isActive: IsActive::fromBool(true),
    );
}

it('creates an order-discount promocode with a percent value', function () {
    $promocode = makePromocodeEntity(percent: Percent::fromInt(10));

    expect($promocode->isCreated())->toBeTrue()
        ->and($promocode->getUsed()->getValue())->toBe(0)
        ->and($promocode->isRedeemableAt(new DateTimeImmutable))->toBeTrue();
});

it('rejects a discounting promocode with both percent and amount', function () {
    makePromocodeEntity(percent: Percent::fromInt(10), amount: Cents::fromInt(500));
})->throws(DomainException::class);

it('rejects a discounting promocode with neither percent nor amount', function () {
    makePromocodeEntity();
})->throws(DomainException::class);

it('rejects a free-delivery promocode carrying a value', function () {
    makePromocodeEntity(type: PromocodeType::FreeDelivery, percent: Percent::fromInt(10));
})->throws(DomainException::class);

it('rejects an unordered validity window', function () {
    makePromocodeEntity(
        percent: Percent::fromInt(10),
        startedAt: new DateTimeImmutable('2026-07-10'),
        expiredAt: new DateTimeImmutable('2026-07-01'),
    );
})->throws(DomainException::class);

it('is not redeemable outside the window or over the usage limit', function () {
    $expired = makePromocodeEntity(
        percent: Percent::fromInt(10),
        expiredAt: new DateTimeImmutable('-1 day'),
    );

    expect($expired->isRedeemableAt(new DateTimeImmutable))->toBeFalse();

    $future = makePromocodeEntity(
        percent: Percent::fromInt(10),
        startedAt: new DateTimeImmutable('+1 day'),
    );

    expect($future->isRedeemableAt(new DateTimeImmutable))->toBeFalse();
});
