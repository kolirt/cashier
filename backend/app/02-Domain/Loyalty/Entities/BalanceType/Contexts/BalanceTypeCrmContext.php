<?php

declare(strict_types=1);

namespace App\Domain\Loyalty\Entities\BalanceType\Contexts;

use App\Domain\Loyalty\Entities\BalanceType\BalanceType;
use App\Domain\Loyalty\Entities\BalanceType\Events\BalanceTypeWasCreated;
use App\Domain\Loyalty\Entities\BalanceType\Events\BalanceTypeWasDeleted;
use App\Domain\Loyalty\Entities\BalanceType\Events\BalanceTypeWasUpdated;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeCode;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\OrderRewardPercent;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\WithdrawRate;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\ValueObjects\TranslatableString;

final readonly class BalanceTypeCrmContext
{
    public function __construct(
        private BalanceType $balanceType,
    ) {}

    public static function create(
        RegionId $regionId,
        TranslatableString $name,
        BalanceTypeCode $code,
        OrderRewardPercent $orderRewardPercent,
        WithdrawRate $withdrawRate,
        IsActive $isActive,
    ): self {
        $balanceType = BalanceType::create(
            regionId: $regionId,
            name: $name,
            code: $code,
            orderRewardPercent: $orderRewardPercent,
            withdrawRate: $withdrawRate,
            isActive: $isActive,
        );

        $balanceType->recordEvent(new BalanceTypeWasCreated($balanceType));

        return new self($balanceType);
    }

    public function rename(TranslatableString $name): self
    {
        $this->balanceType->changeName($name);

        return $this;
    }

    public function recode(BalanceTypeCode $code): self
    {
        $this->balanceType->changeCode($code);

        return $this;
    }

    public function changeReward(OrderRewardPercent $percent): self
    {
        $this->balanceType->changeOrderRewardPercent($percent);

        return $this;
    }

    public function changeWithdrawRate(WithdrawRate $rate): self
    {
        $this->balanceType->changeWithdrawRate($rate);

        return $this;
    }

    public function toggleActive(): self
    {
        $this->balanceType->changeIsActive(
            IsActive::fromBool(!$this->balanceType->getIsActive()->getValue()),
        );

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->balanceType->guard();

        $this->balanceType->recordEvent(new BalanceTypeWasUpdated($this->balanceType));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->balanceType->recordEvent(new BalanceTypeWasDeleted($this->balanceType->getId()));

        return $this;
    }

    public function getBalanceType(): BalanceType
    {
        return $this->balanceType;
    }
}
