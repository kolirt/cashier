<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\DeleteRegion;

use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\Region\Contexts\RegionCrmContext;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeleteRegionUseCase
{
    public function __construct(
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeleteRegionInput $input): void
    {
        $regionId = RegionId::fromString($input->id);

        $region = $this->regions->find($regionId);

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $input->id);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Regions,
            PermissionAction::Delete,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $region = $this->transaction->execute(function () use ($input, $regionId) {
            $region = $this->regions->lockForUpdate()->find($regionId);

            if (is_null($region)) {
                throw EntityNotFoundException::create('Region', $input->id);
            }

            $this->regions->delete($regionId);

            return $region;
        });

        (new RegionCrmContext($region))->recordDeleted();

        $this->eventDispatcher->dispatchAll([$region]);
    }
}
