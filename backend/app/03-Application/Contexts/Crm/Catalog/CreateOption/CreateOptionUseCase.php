<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\CreateOption;

use App\Application\Contexts\Crm\Catalog\Shared\OptionResponse;
use App\Application\Interfaces\Repositories\Option\OptionRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Catalog\Entities\Option\Contexts\OptionCrmContext;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;

final readonly class CreateOptionUseCase
{
    public function __construct(
        private OptionRepositoryInterface $options,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateOptionInput $input): OptionResponse
    {
        $regionId = RegionId::fromString($input->regionId);

        $region = $this->regions->find($regionId);

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $input->regionId);
        }

        // An option is created under a region, so the grant is checked by the
        // region's shop scope OR the region scope itself.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Catalog,
            PermissionAction::Create,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $option = $this->transaction->execute(function () use ($input, $regionId) {
            $option = OptionCrmContext::create(
                regionId: $regionId,
                name: TranslatableString::fromArray($input->name),
                isActive: IsActive::fromBool($input->isActive),
                sortOrder: SortOrder::fromInt($input->sortOrder),
            )->getOption();

            $this->options->save($option);

            return $option;
        });

        $this->eventDispatcher->dispatchAll([$option]);

        return OptionResponse::fromEntity($option);
    }
}
