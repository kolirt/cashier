<?php

declare(strict_types=1);

namespace App\Domain\Loyalty\Entities\BalanceType;

use App\Domain\Loyalty\Entities\BalanceType\Traits\BalanceTypeGuards;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeCode;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeId;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\OrderRewardPercent;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\WithdrawRate;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\Entities\Entity;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;

/**
 * A loyalty (bonus) program scoped to a region. A region may run several,
 * each with its own accrual rate and spend rate; every client keeps a separate
 * balance per program.
 */
final class BalanceType extends Entity
{
    use BalanceTypeGuards;

    public function __construct(
        protected BalanceTypeId $id,
        protected RegionId $regionId,
        protected TranslatableString $name,
        protected BalanceTypeCode $code,
        protected OrderRewardPercent $orderRewardPercent,
        protected WithdrawRate $withdrawRate,
        protected IsActive $isActive,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function create(
        RegionId $regionId,
        TranslatableString $name,
        BalanceTypeCode $code,
        OrderRewardPercent $orderRewardPercent,
        WithdrawRate $withdrawRate,
        IsActive $isActive,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: BalanceTypeId::generate(),
            regionId: $regionId,
            name: $name,
            code: $code,
            orderRewardPercent: $orderRewardPercent,
            withdrawRate: $withdrawRate,
            isActive: $isActive,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->guard();
        $entity->markAsCreated();

        return $entity;
    }

    /**
     * The bonus amount (in cents) accrued for an order of the given total.
     * Fractions are floored.
     */
    public function orderReward(Cents $orderTotal): Cents
    {
        return Cents::fromInt(
            intdiv($orderTotal->getValue() * $this->orderRewardPercent->getValue(), 100),
        );
    }

    protected function changeable(): array
    {
        return ['name', 'code', 'orderRewardPercent', 'withdrawRate', 'isActive'];
    }
}
