<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\DeleteStreet;

use App\Application\Interfaces\Repositories\City\CityRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Street\StreetRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\Street\Contexts\StreetCrmContext;
use App\Domain\ShopManagement\Entities\Street\ValueObjects\StreetId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeleteStreetUseCase
{
    public function __construct(
        private StreetRepositoryInterface $streets,
        private CityRepositoryInterface $cities,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeleteStreetInput $input): void
    {
        $streetId = StreetId::fromString($input->id);

        $street = $this->streets->find($streetId);

        if (is_null($street)) {
            throw EntityNotFoundException::create('Street', $input->id);
        }

        $city = $this->cities->find($street->getCityId());

        if (is_null($city)) {
            throw EntityNotFoundException::create('City', $street->getCityId()->getValueAsString());
        }

        $region = $this->regions->find($city->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $city->getRegionId()->getValueAsString());
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Regions,
            PermissionAction::Delete,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $street = $this->transaction->execute(function () use ($input, $streetId) {
            $street = $this->streets->lockForUpdate()->find($streetId);

            if (is_null($street)) {
                throw EntityNotFoundException::create('Street', $input->id);
            }

            $this->streets->delete($streetId);

            return $street;
        });

        (new StreetCrmContext($street))->recordDeleted();

        $this->eventDispatcher->dispatchAll([$street]);
    }
}
