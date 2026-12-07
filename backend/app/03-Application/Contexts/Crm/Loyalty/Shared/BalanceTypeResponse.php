<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\Shared;

use App\Domain\Loyalty\Entities\BalanceType\BalanceType;
use App\Shared\DTOs\DtoResponse;

final readonly class BalanceTypeResponse extends DtoResponse
{
    /**
     * @param  array<string, string>  $name
     */
    public function __construct(
        public string $id,
        public string $regionId,
        public array $name,
        public string $code,
        public int $orderRewardPercent,
        public int $withdrawRate,
        public bool $isActive,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(BalanceType $balanceType): self
    {
        return new self(
            id: $balanceType->getId()->getValueAsString(),
            regionId: $balanceType->getRegionId()->getValueAsString(),
            name: $balanceType->getName()->toArray(),
            code: $balanceType->getCode()->getValue(),
            orderRewardPercent: $balanceType->getOrderRewardPercent()->getValue(),
            withdrawRate: $balanceType->getWithdrawRate()->getValue(),
            isActive: $balanceType->getIsActive()->getValue(),
            createdAt: $balanceType->getCreatedAt()->format('c'),
            updatedAt: $balanceType->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'region_id' => $this->regionId,
            'name' => $this->name,
            'code' => $this->code,
            'order_reward_percent' => $this->orderRewardPercent,
            'withdraw_rate' => $this->withdrawRate,
            'is_active' => $this->isActive,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
