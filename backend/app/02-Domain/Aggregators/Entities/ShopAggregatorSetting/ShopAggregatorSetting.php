<?php

declare(strict_types=1);

namespace App\Domain\Aggregators\Entities\ShopAggregatorSetting;

use App\Domain\Aggregators\Entities\ShopAggregatorSetting\ValueObjects\ShopAggregatorSettingId;
use App\Domain\Aggregators\ValueObjects\FrontpadCode;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

/**
 * Per-shop Frontpad codes for the synthetic service positions an aggregator
 * order adds on top of catalogue lines: delivery, minimum-basket surcharge,
 * service fee, and the default product used when an external code is unmapped.
 * One row per shop (unique shop_id).
 */
final class ShopAggregatorSetting extends Entity
{
    public function __construct(
        protected ShopAggregatorSettingId $id,
        protected ShopId $shopId,
        protected ?FrontpadCode $deliveryCode,
        protected ?FrontpadCode $surchargeCode,
        protected ?FrontpadCode $serviceFeeCode,
        protected ?FrontpadCode $defaultProductCode,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function create(
        ShopId $shopId,
        ?FrontpadCode $deliveryCode,
        ?FrontpadCode $surchargeCode,
        ?FrontpadCode $serviceFeeCode,
        ?FrontpadCode $defaultProductCode,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: ShopAggregatorSettingId::generate(),
            shopId: $shopId,
            deliveryCode: $deliveryCode,
            surchargeCode: $surchargeCode,
            serviceFeeCode: $serviceFeeCode,
            defaultProductCode: $defaultProductCode,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->markAsCreated();

        return $entity;
    }

    public function change(
        ?FrontpadCode $deliveryCode,
        ?FrontpadCode $surchargeCode,
        ?FrontpadCode $serviceFeeCode,
        ?FrontpadCode $defaultProductCode,
    ): void {
        $this->changeDeliveryCode($deliveryCode);
        $this->changeSurchargeCode($surchargeCode);
        $this->changeServiceFeeCode($serviceFeeCode);
        $this->changeDefaultProductCode($defaultProductCode);
    }

    public function guard(): void {}

    protected function changeable(): array
    {
        return ['deliveryCode', 'surchargeCode', 'serviceFeeCode', 'defaultProductCode'];
    }
}
