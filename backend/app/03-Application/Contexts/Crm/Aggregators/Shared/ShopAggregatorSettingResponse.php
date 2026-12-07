<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Aggregators\Shared;

use App\Domain\Aggregators\Entities\ShopAggregatorSetting\ShopAggregatorSetting;
use App\Shared\DTOs\DtoResponse;

final readonly class ShopAggregatorSettingResponse extends DtoResponse
{
    public function __construct(
        public string $shopId,
        public ?string $deliveryCode,
        public ?string $surchargeCode,
        public ?string $serviceFeeCode,
        public ?string $defaultProductCode,
    ) {}

    public static function fromEntity(ShopAggregatorSetting $setting): self
    {
        return new self(
            shopId: $setting->getShopId()->getValueAsString(),
            deliveryCode: $setting->getDeliveryCode()?->getValue(),
            surchargeCode: $setting->getSurchargeCode()?->getValue(),
            serviceFeeCode: $setting->getServiceFeeCode()?->getValue(),
            defaultProductCode: $setting->getDefaultProductCode()?->getValue(),
        );
    }

    public static function empty(string $shopId): self
    {
        return new self($shopId, null, null, null, null);
    }

    public function toArray(): array
    {
        return [
            'shop_id' => $this->shopId,
            'delivery_code' => $this->deliveryCode,
            'surcharge_code' => $this->surchargeCode,
            'service_fee_code' => $this->serviceFeeCode,
            'default_product_code' => $this->defaultProductCode,
        ];
    }
}
