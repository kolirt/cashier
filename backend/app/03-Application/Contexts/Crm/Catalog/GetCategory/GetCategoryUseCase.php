<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\GetCategory;

use App\Application\Contexts\Crm\Catalog\Shared\CategoryResponse;
use App\Application\Interfaces\Repositories\Category\CategoryRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetCategoryUseCase
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetCategoryInput $input): CategoryResponse
    {
        $category = $this->categories->find(CategoryId::fromString($input->id));

        if (is_null($category)) {
            throw EntityNotFoundException::create('Category', $input->id);
        }

        $region = $this->regions->find($category->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $category->getRegionId()->getValueAsString());
        }

        // Either a shop-scoped grant (matched on the region's shop) or a
        // region-scoped grant (matched on the region id) satisfies the check.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Catalog,
            PermissionAction::View,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        return CategoryResponse::fromEntity($category);
    }
}
