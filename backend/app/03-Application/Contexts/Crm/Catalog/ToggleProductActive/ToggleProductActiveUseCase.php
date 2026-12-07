<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\ToggleProductActive;

use App\Application\Contexts\Crm\Catalog\Shared\ProductResponse;
use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Catalog\Entities\Product\Contexts\ProductCrmContext;
use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class ToggleProductActiveUseCase
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(ToggleProductActiveInput $input): ProductResponse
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

        $product = $this->transaction->execute(function () use ($input, $productId) {
            $product = $this->products->lockForUpdate()->find($productId);

            if (is_null($product)) {
                throw EntityNotFoundException::create('Product', $input->id);
            }

            (new ProductCrmContext($product))
                ->setActive(IsActive::fromBool(!$product->getIsActive()->getValue()))
                ->recordUpdated();

            $this->products->save($product);

            return $product;
        });

        $this->eventDispatcher->dispatchAll([$product]);

        return ProductResponse::fromEntity($product);
    }
}
