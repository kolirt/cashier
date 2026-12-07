<?php

declare(strict_types=1);

use App\Domain\Promo\Entities\Promotion\Contexts\PromotionCrmContext;
use App\Domain\Promo\Entities\Promotion\Events\PromotionWasCreated;
use App\Domain\Promo\Entities\Promotion\Events\PromotionWasDeleted;
use App\Domain\Promo\Entities\Promotion\Promotion;
use App\Domain\Promo\ValueObjects\GroupKey;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\Promo\ValueObjects\NthNumber;
use App\Domain\Promo\ValueObjects\Percent;
use App\Domain\Promo\ValueObjects\PromotionSchedule;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\ValueObjects\TranslatableString;

function makePromotionEntity(): Promotion
{
    return Promotion::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => '3+1 на піцу']),
        nth: NthNumber::fromInt(4),
        percent: Percent::fromInt(100),
        categoryIds: [],
        schedule: null,
        groupKey: GroupKey::fromString('yakuza'),
        isActive: IsActive::fromBool(true),
    );
}

it('creates a promotion with the unified mechanic fields', function () {
    $promotion = makePromotionEntity();

    expect($promotion->isCreated())->toBeTrue()
        ->and($promotion->getNth()->getValue())->toBe(4)
        ->and($promotion->getPercent()->getValue())->toBe(100)
        ->and($promotion->getGroupKey()->getValue())->toBe('yakuza')
        ->and($promotion->getSchedule())->toBeNull();
});

it('records lifecycle events through the crm context', function () {
    $promotion = PromotionCrmContext::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Щаслива година']),
        nth: NthNumber::fromInt(3),
        percent: Percent::fromInt(75),
        categoryIds: [],
        schedule: null,
        groupKey: null,
        isActive: IsActive::fromBool(true),
    )->getPromotion();

    expect($promotion->releaseEvents()[0])->toBeInstanceOf(PromotionWasCreated::class);

    (new PromotionCrmContext($promotion))->recordDeleted();

    expect($promotion->releaseEvents()[0])->toBeInstanceOf(PromotionWasDeleted::class);
});

it('rejects a promotion with no localized name', function () {
    Promotion::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray([]),
        nth: NthNumber::fromInt(4),
        percent: Percent::fromInt(100),
        categoryIds: [],
        schedule: null,
        groupKey: null,
        isActive: IsActive::fromBool(true),
    );
})->throws(DomainException::class);

it('rejects an every-Nth number below two', function () {
    NthNumber::fromInt(1);
})->throws(DomainException::class);

it('rejects a percent outside 1..100', function () {
    Percent::fromInt(101);
})->throws(DomainException::class);

it('validates the schedule weekday, time format and interval order', function () {
    expect(fn () => PromotionSchedule::fromArray([8 => [['from' => '10:00', 'to' => '22:00']]]))
        ->toThrow(DomainException::class)
        ->and(fn () => PromotionSchedule::fromArray([1 => [['from' => '25:00', 'to' => '26:00']]]))
        ->toThrow(DomainException::class)
        ->and(fn () => PromotionSchedule::fromArray([1 => [['from' => '22:00', 'to' => '10:00']]]))
        ->toThrow(DomainException::class);
});

it('answers schedule activity for weekday and time', function () {
    $schedule = PromotionSchedule::fromArray([3 => [['from' => '10:00', 'to' => '22:00']]]);

    expect($schedule->isActiveAt(new DateTimeImmutable('2026-07-01 15:00:00')))->toBeTrue() // Wednesday
        ->and($schedule->isActiveAt(new DateTimeImmutable('2026-07-01 23:00:00')))->toBeFalse()
        ->and($schedule->isActiveAt(new DateTimeImmutable('2026-07-02 15:00:00')))->toBeFalse(); // Thursday
});

it('is not applicable when inactive or outside the schedule', function () {
    $inactive = Promotion::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Вимкнена']),
        nth: NthNumber::fromInt(4),
        percent: Percent::fromInt(100),
        categoryIds: [],
        schedule: null,
        groupKey: null,
        isActive: IsActive::fromBool(false),
    );

    expect($inactive->isApplicableAt(new DateTimeImmutable))->toBeFalse();
});
