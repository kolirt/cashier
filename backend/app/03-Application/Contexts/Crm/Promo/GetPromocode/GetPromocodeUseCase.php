<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\GetPromocode;

use App\Application\Contexts\Crm\Promo\Shared\PromocodeResponse;
use App\Application\Interfaces\Repositories\Promocode\PromocodeRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Promo\Entities\Promocode\ValueObjects\PromocodeId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetPromocodeUseCase
{
    public function __construct(
        private PromocodeRepositoryInterface $promocodes,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetPromocodeInput $input): PromocodeResponse
    {
        $promocode = $this->promocodes->find(PromocodeId::fromString($input->id));

        if (is_null($promocode)) {
            throw EntityNotFoundException::create('Promocode', $input->id);
        }

        $region = $this->regions->find($promocode->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $promocode->getRegionId()->getValueAsString());
        }

        // Either a shop-scoped grant (matched on the region's shop) or a
        // region-scoped grant (matched on the region id) satisfies the check.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Promo,
            PermissionAction::View,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        return PromocodeResponse::fromEntity($promocode);
    }
}
