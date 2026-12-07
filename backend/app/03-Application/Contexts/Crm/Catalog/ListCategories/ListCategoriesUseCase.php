<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\ListCategories;

use App\Application\Contexts\Crm\Catalog\ListCategories\Response\CategoryListResponse;
use App\Application\Interfaces\Repositories\Category\CategoryRepositoryInterface;
use App\Application\Interfaces\Repositories\Category\Criteria\CategoryIsActiveCriteria;
use App\Application\Interfaces\Repositories\Category\Criteria\CategoryRegionCriteria;
use App\Application\Interfaces\Repositories\Category\Criteria\CategoryScopeCriteria;
use App\Application\Interfaces\Repositories\Category\Criteria\CategorySearchCriteria;
use App\Application\Interfaces\Repositories\Category\Criteria\CategoryShopCriteria;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListCategoriesUseCase
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListCategoriesQuery $query): CategoryListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // A category is visible when the user may see its region OR its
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

        $result = $this->categories
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new CategoryScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->regionId),
                fn () => new CategoryRegionCriteria((string) $query->regionId),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new CategoryShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new CategorySearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new CategoryIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return CategoryListResponse::fromResult($result);
    }
}
