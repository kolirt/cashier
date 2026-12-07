<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\CreateDiscount;

use App\Application\Contexts\Crm\Promo\Shared\DiscountResponse;
use App\Application\Contexts\Crm\Promo\Shared\PromoRegionGuard;
use App\Application\Interfaces\Repositories\Discount\DiscountRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\Promo\Entities\Discount\Contexts\DiscountCrmContext;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\Promo\ValueObjects\Quantity;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use DateTimeImmutable;

final readonly class CreateDiscountUseCase
{
    public function __construct(
        private DiscountRepositoryInterface $discounts,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private PromoRegionGuard $regionGuard,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateDiscountInput $input): DiscountResponse
    {
        $regionId = RegionId::fromString($input->regionId);

        $region = $this->regions->find($regionId);

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $input->regionId);
        }

        // A discount is created under a region, so the grant is checked by the
        // region's shop scope OR the region scope itself.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Promo,
            PermissionAction::Create,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        // The referenced product variation must exist and its product must
        // live in the same region as the discount (404 / 422 otherwise).
        $this->regionGuard->ensureVariation($input->productVariationId, $regionId);

        $discount = $this->transaction->execute(function () use ($input, $regionId) {
            $discount = DiscountCrmContext::create(
                regionId: $regionId,
                productVariationId: ProductVariationId::fromString($input->productVariationId),
                price: Cents::fromInt($input->price),
                startAt: is_null($input->startAt) ? null : new DateTimeImmutable($input->startAt),
                endAt: is_null($input->endAt) ? null : new DateTimeImmutable($input->endAt),
                quantity: Quantity::optionalFromInt($input->quantity),
                isActive: IsActive::fromBool($input->isActive),
            )->getDiscount();

            $this->discounts->save($discount);

            return $discount;
        });

        $this->eventDispatcher->dispatchAll([$discount]);

        return DiscountResponse::fromEntity($discount);
    }
}
