<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Aggregators\GetShopSetting;

use App\Application\Contexts\Crm\Aggregators\Shared\ShopAggregatorSettingResponse;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Repositories\ShopAggregatorSetting\ShopAggregatorSettingRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetShopAggregatorSettingUseCase
{
    public function __construct(
        private ShopAggregatorSettingRepositoryInterface $settings,
        private ShopRepositoryInterface $shops,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetShopAggregatorSettingInput $input): ShopAggregatorSettingResponse
    {
        $shopId = ShopId::fromString($input->shopId);
        $shop = $this->shops->find($shopId);

        if (is_null($shop)) {
            throw EntityNotFoundException::create('Shop', $input->shopId);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Settings,
            PermissionAction::View,
            scopeShopId: $shopId,
        );

        $setting = $this->settings->findForShop($shopId);

        return is_null($setting)
            ? ShopAggregatorSettingResponse::empty($input->shopId)
            : ShopAggregatorSettingResponse::fromEntity($setting);
    }
}
