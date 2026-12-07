<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\UpdateProductVariation;

use App\Application\Contexts\Crm\Catalog\Shared\ProductVariationResponse;
use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Catalog\Entities\ProductVariation\Contexts\ProductVariationCrmContext;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\Catalog\ValueObjects\Cents;
use App\Domain\Catalog\ValueObjects\ExternalCodes;
use App\Domain\Catalog\ValueObjects\FrontpadId;
use App\Domain\Catalog\ValueObjects\Quantity;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\Catalog\ValueObjects\Weight;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class UpdateProductVariationUseCase
{
    public function __construct(
        private ProductVariationRepositoryInterface $productVariations,
        private ProductRepositoryInterface $products,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdateProductVariationInput $input): ProductVariationResponse
    {
        $productVariationId = ProductVariationId::fromString($input->id);

        $productVariation = $this->productVariations->find($productVariationId);

        if (is_null($productVariation)) {
            throw EntityNotFoundException::create('ProductVariation', $input->id);
        }

        $product = $this->products->find($productVariation->getProductId());

        if (is_null($product)) {
            throw EntityNotFoundException::create('Product', $productVariation->getProductId()->getValueAsString());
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

        $productVariation = $this->transaction->execute(function () use ($input, $productVariationId) {
            $productVariation = $this->productVariations->lockForUpdate()->find($productVariationId);

            if (is_null($productVariation)) {
                throw EntityNotFoundException::create('ProductVariation', $input->id);
            }

            (new ProductVariationCrmContext($productVariation))
                ->reprice(Cents::fromInt($input->price))
                ->setWeight(Weight::optionalFromInt($input->weight))
                ->setQuantity(Quantity::optionalFromInt($input->quantity))
                ->reorder(SortOrder::fromInt($input->sortOrder))
                ->setFrontpadId(FrontpadId::optionalFromInt($input->frontpadId))
                ->setExternalCodes(ExternalCodes::fromOptionalArray($input->externalCodes))
                ->recordUpdated();

            $this->productVariations->save($productVariation);

            return $productVariation;
        });

        $this->eventDispatcher->dispatchAll([$productVariation]);

        return ProductVariationResponse::fromEntity($productVariation);
    }
}
