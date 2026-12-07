<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\CreateBalanceType;

final readonly class CreateBalanceTypeInput
{
    /**
     * @param  array<string, string>  $name
     */
    public function __construct(
        public string $actingUserId,
        public string $regionId,
        public array $name,
        public string $code,
        public int $orderRewardPercent,
        public int $withdrawRate,
        public bool $isActive,
    ) {}
}
