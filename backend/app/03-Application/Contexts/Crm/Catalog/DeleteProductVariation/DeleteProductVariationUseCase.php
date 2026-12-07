<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\DeleteProductVariation;

use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Catalog\Entities\ProductVariation\Contexts\ProductVariationCrmContext;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeleteProductVariationUseCase
{
    public function __construct(
        private ProductVariationRepositoryInterface $productVariations,
        private ProductRepositoryInterface $products,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeleteProductVariationInput $input): void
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
            PermissionAction::Delete,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $productVariation = $this->transaction->execute(function () use ($input, $productVariationId) {
            $productVariation = $this->productVariations->lockForUpdate()->find($productVariationId);

            if (is_null($productVariation)) {
                throw EntityNotFoundException::create('ProductVariation', $input->id);
            }

            $this->productVariations->delete($productVariationId);

            return $productVariation;
        });

        (new ProductVariationCrmContext($productVariation))->recordDeleted();

        $this->eventDispatcher->dispatchAll([$productVariation]);
    }
}
