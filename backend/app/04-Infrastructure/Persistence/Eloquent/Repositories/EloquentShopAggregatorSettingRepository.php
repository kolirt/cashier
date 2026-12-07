<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\ShopAggregatorSetting\ShopAggregatorSettingRepositoryInterface;
use App\Domain\Aggregators\Entities\ShopAggregatorSetting\ShopAggregatorSetting;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\ShopAggregatorSettingModel;

final class EloquentShopAggregatorSettingRepository extends EloquentRepository implements ShopAggregatorSettingRepositoryInterface
{
    public function findForShop(ShopId $shopId): ?ShopAggregatorSetting
    {
        /** @var ShopAggregatorSettingModel|null $model */
        $model = ShopAggregatorSettingModel::query()
            ->where('shop_id', $shopId->getValueAsBinary())
            ->first();

        return $model?->toEntity();
    }

    public function save(ShopAggregatorSetting $setting): void
    {
        if ($setting->isCreated()) {
            ShopAggregatorSettingModel::query()->create([
                'id' => $setting->getId()->getValueAsBinary(),
                'shop_id' => $setting->getShopId()->getValueAsBinary(),
                'delivery_code' => $setting->getDeliveryCode()?->getValue(),
                'surcharge_code' => $setting->getSurchargeCode()?->getValue(),
                'service_fee_code' => $setting->getServiceFeeCode()?->getValue(),
                'default_product_code' => $setting->getDefaultProductCode()?->getValue(),
            ]);
        } elseif ($setting->isDirty()) {
            ShopAggregatorSettingModel::query()
                ->where('id', $setting->getId()->getValueAsBinary())
                ->update($this->onlyDirty($setting, [
                    'deliveryCode' => ['delivery_code' => $setting->getDeliveryCode()?->getValue()],
                    'surchargeCode' => ['surcharge_code' => $setting->getSurchargeCode()?->getValue()],
                    'serviceFeeCode' => ['service_fee_code' => $setting->getServiceFeeCode()?->getValue()],
                    'defaultProductCode' => ['default_product_code' => $setting->getDefaultProductCode()?->getValue()],
                ]));
        }

        $setting->markAsPersisted();
    }

    protected function model(): string
    {
        return ShopAggregatorSettingModel::class;
    }
}
