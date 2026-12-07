<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Aggregators\GetShopSetting;

final readonly class GetShopAggregatorSettingInput
{
    public function __construct(
        public string $actingUserId,
        public string $shopId,
    ) {}
}
