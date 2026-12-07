<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\CreateProductVariation;

use App\Application\Contexts\Crm\Catalog\Shared\ProductVariationResponse;
use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Catalog\Entities\ProductVariation\Contexts\ProductVariationCrmContext;
use App\Domain\Catalog\ValueObjects\Cents;
use App\Domain\Catalog\ValueObjects\ExternalCodes;
use App\Domain\Catalog\ValueObjects\FrontpadId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\Quantity;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\Catalog\ValueObjects\Weight;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class CreateProductVariationUseCase
{
    public function __construct(
        private ProductVariationRepositoryInterface $productVariations,
        private ProductRepositoryInterface $products,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateProductVariationInput $input): ProductVariationResponse
    {
        $productId = ProductId::fromString($input->productId);

        $product = $this->products->find($productId);

        if (is_null($product)) {
            throw EntityNotFoundException::create('Product', $input->productId);
        }

        $region = $this->regions->find($product->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $product->getRegionId()->getValueAsString());
        }

        // A product variation is created under a product, so the grant is
        // checked by the product's region's shop scope OR the region scope itself.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Catalog,
            PermissionAction::Create,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $productVariation = $this->transaction->execute(function () use ($input, $productId) {
            $productVariation = ProductVariationCrmContext::create(
                productId: $productId,
                frontpadId: FrontpadId::optionalFromInt($input->frontpadId),
                externalCodes: ExternalCodes::fromOptionalArray($input->externalCodes),
                price: Cents::fromInt($input->price),
                weight: Weight::optionalFromInt($input->weight),
                quantity: Quantity::optionalFromInt($input->quantity),
                isActive: IsActive::fromBool($input->isActive),
                sortOrder: SortOrder::fromInt($input->sortOrder),
            )->getProductVariation();

            $this->productVariations->save($productVariation);

            return $productVariation;
        });

        $this->eventDispatcher->dispatchAll([$productVariation]);

        return ProductVariationResponse::fromEntity($productVariation);
    }
}
