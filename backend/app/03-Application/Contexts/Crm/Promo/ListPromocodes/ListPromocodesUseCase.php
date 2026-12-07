<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\ListPromocodes;

use App\Application\Contexts\Crm\Promo\ListPromocodes\Response\PromocodeListResponse;
use App\Application\Interfaces\Repositories\Promocode\Criteria\PromocodeIsActiveCriteria;
use App\Application\Interfaces\Repositories\Promocode\Criteria\PromocodeRegionCriteria;
use App\Application\Interfaces\Repositories\Promocode\Criteria\PromocodeScopeCriteria;
use App\Application\Interfaces\Repositories\Promocode\Criteria\PromocodeSearchCriteria;
use App\Application\Interfaces\Repositories\Promocode\Criteria\PromocodeShopCriteria;
use App\Application\Interfaces\Repositories\Promocode\PromocodeRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListPromocodesUseCase
{
    public function __construct(
        private PromocodeRepositoryInterface $promocodes,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListPromocodesQuery $query): PromocodeListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // A promocode is visible when the user may see its region OR its
        // region's shop. `null` from either helper means unrestricted access.
        $allowedShops = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::Promo,
            PermissionAction::View,
        );
        $allowedRegions = $this->permissions->allowedRegionIds(
            $userId,
            PermissionSection::Promo,
            PermissionAction::View,
        );

        $unrestricted = is_null($allowedShops) || is_null($allowedRegions);

        if (!$unrestricted && $allowedShops === [] && $allowedRegions === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::Promo->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->promocodes
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new PromocodeScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->regionId),
                fn () => new PromocodeRegionCriteria((string) $query->regionId),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new PromocodeShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new PromocodeSearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new PromocodeIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return PromocodeListResponse::fromResult($result);
    }
}
