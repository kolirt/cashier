<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Aggregators\Entities\ShopAggregatorSetting\ShopAggregatorSetting;
use App\Domain\Aggregators\Entities\ShopAggregatorSetting\ValueObjects\ShopAggregatorSettingId;
use App\Domain\Aggregators\ValueObjects\FrontpadCode;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use DateTimeImmutable;

class ShopAggregatorSettingModel extends ModelWithUlid
{
    protected $table = 'shop_aggregator_settings';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'shop_id',
        'delivery_code',
        'surcharge_code',
        'service_fee_code',
        'default_product_code',
    ];

    protected $casts = [
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): ShopAggregatorSetting
    {
        return new ShopAggregatorSetting(
            id: ShopAggregatorSettingId::fromBinary($this->id),
            shopId: ShopId::fromBinary($this->shop_id),
            deliveryCode: FrontpadCode::fromOptionalString($this->delivery_code),
            surchargeCode: FrontpadCode::fromOptionalString($this->surcharge_code),
            serviceFeeCode: FrontpadCode::fromOptionalString($this->service_fee_code),
            defaultProductCode: FrontpadCode::fromOptionalString($this->default_product_code),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
