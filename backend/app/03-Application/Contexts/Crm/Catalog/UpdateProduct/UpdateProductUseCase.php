<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\UpdateProduct;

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
use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Catalog\Entities\Tag\ValueObjects\TagId;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;

final readonly class UpdateProductUseCase
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private CatalogRegionGuard $regionGuard,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdateProductInput $input): ProductResponse
    {
        $productId = ProductId::fromString($input->id);

        $product = $this->products->find($productId);

        if (is_null($product)) {
            throw EntityNotFoundException::create('Product', $input->id);
        }

        $region = $this->regions->find($product->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $product->getRegionId()->getValueAsString());
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Catalog,
            PermissionAction::Update,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        // Every referenced catalog record must exist and live in the same
        // region as the product (404 / 422 otherwise).
        $this->regionGuard->ensureCategory($input->categoryId, $product->getRegionId());
        $this->regionGuard->ensureTags($input->tagIds, $product->getRegionId());
        $this->regionGuard->ensureIngredients($input->ingredientIds, $product->getRegionId());
        $this->regionGuard->ensureOptions($input->optionIds, $product->getRegionId());

        $product = $this->transaction->execute(function () use ($input, $productId) {
            $product = $this->products->lockForUpdate()->find($productId);

            if (is_null($product)) {
                throw EntityNotFoundException::create('Product', $input->id);
            }

            (new ProductCrmContext($product))
                ->rename(TranslatableString::fromArray($input->name))
                ->redescribe(TranslatableString::fromOptionalArray($input->description))
                ->recategorize(is_null($input->categoryId) ? null : CategoryId::fromString($input->categoryId))
                ->reorder(SortOrder::fromInt($input->sortOrder))
                ->syncTags(array_map(fn (string $id) => TagId::fromString($id), $input->tagIds))
                ->syncIngredients(array_map(fn (string $id) => IngredientId::fromString($id), $input->ingredientIds))
                ->syncOptions(array_map(fn (string $id) => OptionId::fromString($id), $input->optionIds))
                ->recordUpdated();

            $this->products->save($product);

            return $product;
        });

        $this->eventDispatcher->dispatchAll([$product]);

        return ProductResponse::fromEntity($product);
    }
}
