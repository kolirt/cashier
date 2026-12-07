<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\DeleteDiscount;

use App\Application\Interfaces\Repositories\Discount\DiscountRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Promo\Entities\Discount\Contexts\DiscountCrmContext;
use App\Domain\Promo\Entities\Discount\ValueObjects\DiscountId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeleteDiscountUseCase
{
    public function __construct(
        private DiscountRepositoryInterface $discounts,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeleteDiscountInput $input): void
    {
        $discountId = DiscountId::fromString($input->id);

        $discount = $this->discounts->find($discountId);

        if (is_null($discount)) {
            throw EntityNotFoundException::create('Discount', $input->id);
        }

        $region = $this->regions->find($discount->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $discount->getRegionId()->getValueAsString());
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Promo,
            PermissionAction::Delete,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $discount = $this->transaction->execute(function () use ($input, $discountId) {
            $discount = $this->discounts->lockForUpdate()->find($discountId);

            if (is_null($discount)) {
                throw EntityNotFoundException::create('Discount', $input->id);
            }

            $this->discounts->delete($discountId);

            return $discount;
        });

        (new DiscountCrmContext($discount))->recordDeleted();

        $this->eventDispatcher->dispatchAll([$discount]);
    }
}
