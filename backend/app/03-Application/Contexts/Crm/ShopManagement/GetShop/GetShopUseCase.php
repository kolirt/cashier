<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\GetShop;

use App\Application\Contexts\Crm\ShopManagement\Shared\ShopResponse;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetShopUseCase
{
    public function __construct(
        private ShopRepositoryInterface $shops,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetShopInput $input): ShopResponse
    {
        $shopId = ShopId::fromString($input->id);

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Shops,
            PermissionAction::View,
            scopeShopId: $shopId,
        );

        $shop = $this->shops->find($shopId);

        if (is_null($shop)) {
            throw EntityNotFoundException::create('Shop', $input->id);
        }

        return ShopResponse::fromEntity($shop);
    }
}
