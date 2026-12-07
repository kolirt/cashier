<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\ToggleDiscountActive;

use App\Application\Contexts\Crm\Promo\Shared\DiscountResponse;
use App\Application\Interfaces\Repositories\Discount\DiscountRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Promo\Entities\Discount\Contexts\DiscountCrmContext;
use App\Domain\Promo\Entities\Discount\ValueObjects\DiscountId;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class ToggleDiscountActiveUseCase
{
    public function __construct(
        private DiscountRepositoryInterface $discounts,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(ToggleDiscountActiveInput $input): DiscountResponse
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
            PermissionAction::Update,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $discount = $this->transaction->execute(function () use ($input, $discountId) {
            $discount = $this->discounts->lockForUpdate()->find($discountId);

            if (is_null($discount)) {
                throw EntityNotFoundException::create('Discount', $input->id);
            }

            (new DiscountCrmContext($discount))
                ->setActive(IsActive::fromBool(!$discount->getIsActive()->getValue()))
                ->recordUpdated();

            $this->discounts->save($discount);

            return $discount;
        });

        $this->eventDispatcher->dispatchAll([$discount]);

        return DiscountResponse::fromEntity($discount);
    }
}
