<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\CreateStreet;

use App\Application\Contexts\Crm\ShopManagement\Shared\StreetResponse;
use App\Application\Interfaces\Repositories\City\CityRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Street\StreetRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\City\ValueObjects\CityId;
use App\Domain\ShopManagement\Entities\Street\Contexts\StreetCrmContext;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;

final readonly class CreateStreetUseCase
{
    public function __construct(
        private StreetRepositoryInterface $streets,
        private CityRepositoryInterface $cities,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateStreetInput $input): StreetResponse
    {
        $cityId = CityId::fromString($input->cityId);

        $city = $this->cities->find($cityId);

        if (is_null($city)) {
            throw EntityNotFoundException::create('City', $input->cityId);
        }

        $region = $this->regions->find($city->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $city->getRegionId()->getValueAsString());
        }

        // A street is created under a city, so the grant is checked through
        // the city's region: its shop scope OR the region scope itself.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Regions,
            PermissionAction::Create,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $street = $this->transaction->execute(function () use ($input, $cityId) {
            $street = StreetCrmContext::create(
                cityId: $cityId,
                name: TranslatableString::fromArray($input->name),
                isActive: IsActive::fromBool($input->isActive),
            )->getStreet();

            $this->streets->save($street);

            return $street;
        });

        $this->eventDispatcher->dispatchAll([$street]);

        return StreetResponse::fromEntity($street);
    }
}
