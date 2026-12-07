<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Aggregators\UpdateShopSetting;

use App\Application\Contexts\Crm\Aggregators\Shared\ShopAggregatorSettingResponse;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Repositories\ShopAggregatorSetting\ShopAggregatorSettingRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Aggregators\Entities\ShopAggregatorSetting\ShopAggregatorSetting;
use App\Domain\Aggregators\ValueObjects\FrontpadCode;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class UpdateShopAggregatorSettingUseCase
{
    public function __construct(
        private ShopAggregatorSettingRepositoryInterface $settings,
        private ShopRepositoryInterface $shops,
        private PermissionCheckerInterface $permissions,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdateShopAggregatorSettingInput $input): ShopAggregatorSettingResponse
    {
        $shopId = ShopId::fromString($input->shopId);
        $shop = $this->shops->find($shopId);

        if (is_null($shop)) {
            throw EntityNotFoundException::create('Shop', $input->shopId);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Settings,
            PermissionAction::Update,
            scopeShopId: $shopId,
        );

        $setting = $this->transaction->execute(function () use ($shopId, $input) {
            $setting = $this->settings->findForShop($shopId);

            $delivery = FrontpadCode::fromOptionalString($input->deliveryCode);
            $surcharge = FrontpadCode::fromOptionalString($input->surchargeCode);
            $serviceFee = FrontpadCode::fromOptionalString($input->serviceFeeCode);
            $default = FrontpadCode::fromOptionalString($input->defaultProductCode);

            if (is_null($setting)) {
                $setting = ShopAggregatorSetting::create($shopId, $delivery, $surcharge, $serviceFee, $default);
            } else {
                $setting->change($delivery, $surcharge, $serviceFee, $default);
            }

            $this->settings->save($setting);

            return $setting;
        });

        return ShopAggregatorSettingResponse::fromEntity($setting);
    }
}
