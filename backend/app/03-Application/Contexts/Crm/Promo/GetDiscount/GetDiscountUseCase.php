<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\GetDiscount;

use App\Application\Contexts\Crm\Promo\Shared\DiscountResponse;
use App\Application\Interfaces\Repositories\Discount\DiscountRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Promo\Entities\Discount\ValueObjects\DiscountId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetDiscountUseCase
{
    public function __construct(
        private DiscountRepositoryInterface $discounts,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetDiscountInput $input): DiscountResponse
    {
        $discount = $this->discounts->find(DiscountId::fromString($input->id));

        if (is_null($discount)) {
            throw EntityNotFoundException::create('Discount', $input->id);
        }

        $region = $this->regions->find($discount->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $discount->getRegionId()->getValueAsString());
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

        return DiscountResponse::fromEntity($discount);
    }
}
