<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\CreateRegion;

use App\Application\Contexts\Crm\ShopManagement\Shared\RegionResponse;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\Region\Contexts\RegionCrmContext;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;

final readonly class CreateRegionUseCase
{
    public function __construct(
        private RegionRepositoryInterface $regions,
        private ShopRepositoryInterface $shops,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateRegionInput $input): RegionResponse
    {
        $shopId = ShopId::fromString($input->shopId);

        // A region is created under a shop, so the grant is checked by shop scope.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Regions,
            PermissionAction::Create,
            scopeShopId: $shopId,
        );

        if (is_null($this->shops->find($shopId))) {
            throw EntityNotFoundException::create('Shop', $input->shopId);
        }

        $region = $this->transaction->execute(function () use ($input, $shopId) {
            $region = RegionCrmContext::create(
                shopId: $shopId,
                name: TranslatableString::fromArray($input->name),
                isActive: IsActive::fromBool($input->isActive),
                sortOrder: SortOrder::fromInt($input->sortOrder),
            )->getRegion();

            $this->regions->save($region);

            return $region;
        });

        $this->eventDispatcher->dispatchAll([$region]);

        return RegionResponse::fromEntity($region);
    }
}
