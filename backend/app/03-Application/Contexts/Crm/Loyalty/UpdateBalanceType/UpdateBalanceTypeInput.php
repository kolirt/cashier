<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\UpdateBalanceType;

final readonly class UpdateBalanceTypeInput
{
    /**
     * @param  array<string, string>|null  $name
     */
    public function __construct(
        public string $actingUserId,
        public string $id,
        public bool $hasName,
        public ?array $name,
        public bool $hasCode,
        public ?string $code,
        public bool $hasOrderRewardPercent,
        public ?int $orderRewardPercent,
        public bool $hasWithdrawRate,
        public ?int $withdrawRate,
    ) {}
}
