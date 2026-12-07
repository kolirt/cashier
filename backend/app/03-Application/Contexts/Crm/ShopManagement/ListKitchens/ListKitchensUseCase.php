<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ListKitchens;

use App\Application\Contexts\Crm\ShopManagement\ListKitchens\Response\KitchenListResponse;
use App\Application\Interfaces\Repositories\Kitchen\Criteria\KitchenIsActiveCriteria;
use App\Application\Interfaces\Repositories\Kitchen\Criteria\KitchenRegionCriteria;
use App\Application\Interfaces\Repositories\Kitchen\Criteria\KitchenScopeCriteria;
use App\Application\Interfaces\Repositories\Kitchen\Criteria\KitchenSearchCriteria;
use App\Application\Interfaces\Repositories\Kitchen\Criteria\KitchenShopCriteria;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListKitchensUseCase
{
    public function __construct(
        private KitchenRepositoryInterface $kitchens,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListKitchensQuery $query): KitchenListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // A kitchen is visible when the user may see its region OR its region's
        // shop. `null` from either helper means unrestricted access.
        $allowedShops = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::Kitchens,
            PermissionAction::View,
        );
        $allowedRegions = $this->permissions->allowedRegionIds(
            $userId,
            PermissionSection::Kitchens,
            PermissionAction::View,
        );

        $unrestricted = is_null($allowedShops) || is_null($allowedRegions);

        if (!$unrestricted && $allowedShops === [] && $allowedRegions === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::Kitchens->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->kitchens
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new KitchenScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->regionId),
                fn () => new KitchenRegionCriteria((string) $query->regionId),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new KitchenShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new KitchenSearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new KitchenIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return KitchenListResponse::fromResult($result);
    }
}
