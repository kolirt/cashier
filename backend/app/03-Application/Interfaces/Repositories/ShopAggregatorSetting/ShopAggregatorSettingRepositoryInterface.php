<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\ShopAggregatorSetting;

use App\Domain\Aggregators\Entities\ShopAggregatorSetting\ShopAggregatorSetting;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;

interface ShopAggregatorSettingRepositoryInterface
{
    public function findForShop(ShopId $shopId): ?ShopAggregatorSetting;

    public function save(ShopAggregatorSetting $setting): void;
}
