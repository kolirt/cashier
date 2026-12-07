<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\GetPromotion;

use App\Application\Contexts\Crm\Promo\Shared\PromotionResponse;
use App\Application\Interfaces\Repositories\Promotion\PromotionRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Promo\Entities\Promotion\ValueObjects\PromotionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetPromotionUseCase
{
    public function __construct(
        private PromotionRepositoryInterface $promotions,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetPromotionInput $input): PromotionResponse
    {
        $promotion = $this->promotions->find(PromotionId::fromString($input->id));

        if (is_null($promotion)) {
            throw EntityNotFoundException::create('Promotion', $input->id);
        }

        $region = $this->regions->find($promotion->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $promotion->getRegionId()->getValueAsString());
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

        return PromotionResponse::fromEntity($promotion);
    }
}
