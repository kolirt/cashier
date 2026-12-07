<?php

declare(strict_types=1);

use App\Domain\Promo\Entities\Promocode\Enums\PromocodeType;
use App\Domain\Promo\Entities\Promocode\Promocode;
use App\Domain\Promo\Services\PromocodeClientPolicy;
use App\Domain\Promo\ValueObjects\Flag;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\Promo\ValueObjects\Percent;
use App\Domain\Promo\ValueObjects\PromocodeCode;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;

function makePromocode(bool $usedOnce, bool $personal, bool $firstOrderOnly): Promocode
{
    return Promocode::create(
        regionId: RegionId::generate(),
        code: PromocodeCode::fromString('SAVE10'),
        type: PromocodeType::OrderDiscount,
        percent: Percent::fromInt(10),
        amount: null,
        canUsedWithPromotions: Flag::fromBool(false),
        isUsedOnce: Flag::fromBool($usedOnce),
        isPersonal: Flag::fromBool($personal),
        firstOrderOnly: Flag::fromBool($firstOrderOnly),
        minOrderAmount: null,
        maxDiscount: null,
        limit: null,
        startedAt: null,
        expiredAt: null,
        productIds: [],
        categoryIds: [],
        isActive: IsActive::fromBool(true),
    );
}

it('allows an unrestricted promocode for a guest', function () {
    $policy = new PromocodeClientPolicy;

    expect($policy->isUsableBy(makePromocode(false, false, false), false, 0, false))->toBeTrue();
});

it('rejects a client-bound promocode for a guest', function () {
    $policy = new PromocodeClientPolicy;

    expect($policy->isUsableBy(makePromocode(false, true, false), false, 0, false))->toBeFalse()
        ->and($policy->isUsableBy(makePromocode(true, false, false), false, 0, false))->toBeFalse()
        ->and($policy->isUsableBy(makePromocode(false, false, true), false, 0, false))->toBeFalse();
});

it('rejects a first-order promocode when the client already ordered', function () {
    $policy = new PromocodeClientPolicy;

    expect($policy->isUsableBy(makePromocode(false, false, true), true, 3, false))->toBeFalse()
        ->and($policy->isUsableBy(makePromocode(false, false, true), true, 0, false))->toBeTrue();
});

it('rejects a single-use promocode already used by the client', function () {
    $policy = new PromocodeClientPolicy;

    expect($policy->isUsableBy(makePromocode(true, false, false), true, 1, true))->toBeFalse()
        ->and($policy->isUsableBy(makePromocode(true, false, false), true, 1, false))->toBeTrue();
});
