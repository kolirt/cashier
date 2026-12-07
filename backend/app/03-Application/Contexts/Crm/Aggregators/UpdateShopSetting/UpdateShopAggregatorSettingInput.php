<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Aggregators\UpdateShopSetting;

final readonly class UpdateShopAggregatorSettingInput
{
    public function __construct(
        public string $actingUserId,
        public string $shopId,
        public ?string $deliveryCode,
        public ?string $surchargeCode,
        public ?string $serviceFeeCode,
        public ?string $defaultProductCode,
    ) {}
}
