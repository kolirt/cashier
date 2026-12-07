<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\UpdateCategory;

use App\Application\Contexts\Crm\Catalog\Shared\CategoryResponse;
use App\Application\Interfaces\Repositories\Category\CategoryRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Catalog\Entities\Category\Contexts\CategoryCrmContext;
use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;

final readonly class UpdateCategoryUseCase
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdateCategoryInput $input): CategoryResponse
    {
        $categoryId = CategoryId::fromString($input->id);

        $category = $this->categories->find($categoryId);

        if (is_null($category)) {
            throw EntityNotFoundException::create('Category', $input->id);
        }

        $region = $this->regions->find($category->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $category->getRegionId()->getValueAsString());
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Catalog,
            PermissionAction::Update,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $category = $this->transaction->execute(function () use ($input, $categoryId) {
            $category = $this->categories->lockForUpdate()->find($categoryId);

            if (is_null($category)) {
                throw EntityNotFoundException::create('Category', $input->id);
            }

            (new CategoryCrmContext($category))
                ->rename(TranslatableString::fromArray($input->name))
                ->reorder(SortOrder::fromInt($input->sortOrder))
                ->recordUpdated();

            $this->categories->save($category);

            return $category;
        });

        $this->eventDispatcher->dispatchAll([$category]);

        return CategoryResponse::fromEntity($category);
    }
}
