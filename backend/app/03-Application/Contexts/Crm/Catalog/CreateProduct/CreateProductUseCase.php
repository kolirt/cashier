<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\CreateProduct;

use App\Application\Contexts\Crm\Catalog\Shared\CatalogRegionGuard;
use App\Application\Contexts\Crm\Catalog\Shared\ProductResponse;
use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Catalog\Entities\Ingredient\ValueObjects\IngredientId;
use App\Domain\Catalog\Entities\Option\ValueObjects\OptionId;
use App\Domain\Catalog\Entities\Product\Contexts\ProductCrmContext;
use App\Domain\Catalog\Entities\Tag\ValueObjects\TagId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;

final readonly class CreateProductUseCase
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private CatalogRegionGuard $regionGuard,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateProductInput $input): ProductResponse
    {
        $regionId = RegionId::fromString($input->regionId);

        $region = $this->regions->find($regionId);

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $input->regionId);
        }

        // A product is created under a region, so the grant is checked by the
        // region's shop scope OR the region scope itself.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Catalog,
            PermissionAction::Create,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        // Every referenced catalog record must exist and live in the same
        // region as the product (404 / 422 otherwise).
        $this->regionGuard->ensureCategory($input->categoryId, $regionId);
        $this->regionGuard->ensureTags($input->tagIds, $regionId);
        $this->regionGuard->ensureIngredients($input->ingredientIds, $regionId);
        $this->regionGuard->ensureOptions($input->optionIds, $regionId);

        $product = $this->transaction->execute(function () use ($input, $regionId) {
            $product = ProductCrmContext::create(
                regionId: $regionId,
                categoryId: is_null($input->categoryId) ? null : CategoryId::fromString($input->categoryId),
                name: TranslatableString::fromArray($input->name),
                description: TranslatableString::fromOptionalArray($input->description),
                isActive: IsActive::fromBool($input->isActive),
                sortOrder: SortOrder::fromInt($input->sortOrder),
                tagIds: array_map(fn (string $id) => TagId::fromString($id), $input->tagIds),
                ingredientIds: array_map(fn (string $id) => IngredientId::fromString($id), $input->ingredientIds),
                optionIds: array_map(fn (string $id) => OptionId::fromString($id), $input->optionIds),
            )->getProduct();

            $this->products->save($product);

            return $product;
        });

        $this->eventDispatcher->dispatchAll([$product]);

        return ProductResponse::fromEntity($product);
    }
}
