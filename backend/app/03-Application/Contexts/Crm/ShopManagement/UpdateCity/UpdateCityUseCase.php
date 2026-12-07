<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\UpdateCity;

use App\Application\Contexts\Crm\ShopManagement\Shared\CityResponse;
use App\Application\Interfaces\Repositories\City\CityRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\City\Contexts\CityCrmContext;
use App\Domain\ShopManagement\Entities\City\ValueObjects\CityId;
use App\Domain\ShopManagement\Entities\City\ValueObjects\SortOrder;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;

final readonly class UpdateCityUseCase
{
    public function __construct(
        private CityRepositoryInterface $cities,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdateCityInput $input): CityResponse
    {
        $cityId = CityId::fromString($input->id);

        $city = $this->cities->find($cityId);

        if (is_null($city)) {
            throw EntityNotFoundException::create('City', $input->id);
        }

        $region = $this->regions->find($city->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $city->getRegionId()->getValueAsString());
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Regions,
            PermissionAction::Update,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $city = $this->transaction->execute(function () use ($input, $cityId) {
            $city = $this->cities->lockForUpdate()->find($cityId);

            if (is_null($city)) {
                throw EntityNotFoundException::create('City', $input->id);
            }

            (new CityCrmContext($city))
                ->rename(TranslatableString::fromArray($input->name))
                ->reorder(SortOrder::fromInt($input->sortOrder))
                ->recordUpdated();

            $this->cities->save($city);

            return $city;
        });

        $this->eventDispatcher->dispatchAll([$city]);

        return CityResponse::fromEntity($city);
    }
}
