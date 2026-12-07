<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\ListBalanceTypes;

use App\Application\Contexts\Crm\Loyalty\ListBalanceTypes\Response\BalanceTypeListResponse;
use App\Application\Interfaces\Repositories\BalanceType\BalanceTypeRepositoryInterface;
use App\Application\Interfaces\Repositories\BalanceType\Criteria\BalanceTypeIsActiveCriteria;
use App\Application\Interfaces\Repositories\BalanceType\Criteria\BalanceTypeRegionCriteria;
use App\Application\Interfaces\Repositories\BalanceType\Criteria\BalanceTypeScopeCriteria;
use App\Application\Interfaces\Repositories\BalanceType\Criteria\BalanceTypeSearchCriteria;
use App\Application\Interfaces\Repositories\BalanceType\Criteria\BalanceTypeShopCriteria;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListBalanceTypesUseCase
{
    public function __construct(
        private BalanceTypeRepositoryInterface $balanceTypes,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListBalanceTypesQuery $query): BalanceTypeListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        $allowedShops = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::Loyalty,
            PermissionAction::View,
        );
        $allowedRegions = $this->permissions->allowedRegionIds(
            $userId,
            PermissionSection::Loyalty,
            PermissionAction::View,
        );

        $unrestricted = is_null($allowedShops) || is_null($allowedRegions);

        if (!$unrestricted && $allowedShops === [] && $allowedRegions === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::Loyalty->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->balanceTypes
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new BalanceTypeScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->regionId),
                fn () => new BalanceTypeRegionCriteria((string) $query->regionId),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new BalanceTypeShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new BalanceTypeSearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new BalanceTypeIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return BalanceTypeListResponse::fromResult($result);
    }
}
