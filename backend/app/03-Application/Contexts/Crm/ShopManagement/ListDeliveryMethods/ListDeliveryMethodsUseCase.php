<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ListDeliveryMethods;

use App\Application\Contexts\Crm\ShopManagement\ListDeliveryMethods\Response\DeliveryMethodListResponse;
use App\Application\Interfaces\Repositories\DeliveryMethod\Criteria\DeliveryMethodIsActiveCriteria;
use App\Application\Interfaces\Repositories\DeliveryMethod\Criteria\DeliveryMethodRegionCriteria;
use App\Application\Interfaces\Repositories\DeliveryMethod\Criteria\DeliveryMethodScopeCriteria;
use App\Application\Interfaces\Repositories\DeliveryMethod\Criteria\DeliveryMethodSearchCriteria;
use App\Application\Interfaces\Repositories\DeliveryMethod\Criteria\DeliveryMethodShopCriteria;
use App\Application\Interfaces\Repositories\DeliveryMethod\DeliveryMethodRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListDeliveryMethodsUseCase
{
    public function __construct(
        private DeliveryMethodRepositoryInterface $deliveryMethods,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListDeliveryMethodsQuery $query): DeliveryMethodListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // A delivery method is visible when the user may see its region OR its
        // region's shop. `null` from either helper means unrestricted access.
        $allowedShops = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::DeliveryMethods,
            PermissionAction::View,
        );
        $allowedRegions = $this->permissions->allowedRegionIds(
            $userId,
            PermissionSection::DeliveryMethods,
            PermissionAction::View,
        );

        $unrestricted = is_null($allowedShops) || is_null($allowedRegions);

        if (!$unrestricted && $allowedShops === [] && $allowedRegions === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::DeliveryMethods->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->deliveryMethods
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new DeliveryMethodScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->regionId),
                fn () => new DeliveryMethodRegionCriteria((string) $query->regionId),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new DeliveryMethodShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new DeliveryMethodSearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new DeliveryMethodIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return DeliveryMethodListResponse::fromResult($result);
    }
}
