<?php

declare(strict_types=1);

use App\Domain\Loyalty\Entities\BalanceType\BalanceType;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeCode;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\OrderRewardPercent;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\WithdrawRate;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\ValueObjects\TranslatableString;

function makeBalanceType(int $percent = 10): BalanceType
{
    return BalanceType::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Бонуси']),
        code: BalanceTypeCode::fromString('BONUS'),
        orderRewardPercent: OrderRewardPercent::fromInt($percent),
        withdrawRate: WithdrawRate::fromInt(1),
        isActive: IsActive::fromBool(true),
    );
}

it('computes the order reward as a floored percent of the total', function () {
    $balanceType = makeBalanceType(10);

    expect($balanceType->orderReward(Cents::fromInt(1050))->getValue())->toBe(105)
        ->and($balanceType->orderReward(Cents::fromInt(1055))->getValue())->toBe(105)
        ->and($balanceType->orderReward(Cents::fromInt(0))->getValue())->toBe(0);
});

it('rejects a percent outside 0..100', function () {
    OrderRewardPercent::fromInt(101);
})->throws(DomainException::class);

it('rejects a withdraw rate below one', function () {
    WithdrawRate::fromInt(0);
})->throws(DomainException::class);

it('rejects an empty program name', function () {
    BalanceType::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray([]),
        code: BalanceTypeCode::fromString('BONUS'),
        orderRewardPercent: OrderRewardPercent::fromInt(5),
        withdrawRate: WithdrawRate::fromInt(1),
        isActive: IsActive::fromBool(true),
    );
})->throws(DomainException::class);
