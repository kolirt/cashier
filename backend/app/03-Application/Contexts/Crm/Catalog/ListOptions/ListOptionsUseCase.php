<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\ListOptions;

use App\Application\Contexts\Crm\Catalog\ListOptions\Response\OptionListResponse;
use App\Application\Interfaces\Repositories\Option\Criteria\OptionIsActiveCriteria;
use App\Application\Interfaces\Repositories\Option\Criteria\OptionRegionCriteria;
use App\Application\Interfaces\Repositories\Option\Criteria\OptionScopeCriteria;
use App\Application\Interfaces\Repositories\Option\Criteria\OptionSearchCriteria;
use App\Application\Interfaces\Repositories\Option\Criteria\OptionShopCriteria;
use App\Application\Interfaces\Repositories\Option\OptionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListOptionsUseCase
{
    public function __construct(
        private OptionRepositoryInterface $options,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListOptionsQuery $query): OptionListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // An option is visible when the user may see its region OR its
        // region's shop. `null` from either helper means unrestricted access.
        $allowedShops = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::Catalog,
            PermissionAction::View,
        );
        $allowedRegions = $this->permissions->allowedRegionIds(
            $userId,
            PermissionSection::Catalog,
            PermissionAction::View,
        );

        $unrestricted = is_null($allowedShops) || is_null($allowedRegions);

        if (!$unrestricted && $allowedShops === [] && $allowedRegions === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::Catalog->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->options
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new OptionScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->regionId),
                fn () => new OptionRegionCriteria((string) $query->regionId),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new OptionShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new OptionSearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new OptionIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return OptionListResponse::fromResult($result);
    }
}
