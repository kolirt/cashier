<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\CreateCategory;

use App\Application\Contexts\Crm\Catalog\Shared\CategoryResponse;
use App\Application\Interfaces\Repositories\Category\CategoryRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Catalog\Entities\Category\Contexts\CategoryCrmContext;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;

final readonly class CreateCategoryUseCase
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateCategoryInput $input): CategoryResponse
    {
        $regionId = RegionId::fromString($input->regionId);

        $region = $this->regions->find($regionId);

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $input->regionId);
        }

        // A category is created under a region, so the grant is checked by the
        // region's shop scope OR the region scope itself.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Catalog,
            PermissionAction::Create,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $category = $this->transaction->execute(function () use ($input, $regionId) {
            $category = CategoryCrmContext::create(
                regionId: $regionId,
                name: TranslatableString::fromArray($input->name),
                isActive: IsActive::fromBool($input->isActive),
                sortOrder: SortOrder::fromInt($input->sortOrder),
            )->getCategory();

            $this->categories->save($category);

            return $category;
        });

        $this->eventDispatcher->dispatchAll([$category]);

        return CategoryResponse::fromEntity($category);
    }
}
