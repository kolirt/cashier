<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\DeletePromotion;

use App\Application\Interfaces\Repositories\Promotion\PromotionRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Promo\Entities\Promotion\Contexts\PromotionCrmContext;
use App\Domain\Promo\Entities\Promotion\ValueObjects\PromotionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeletePromotionUseCase
{
    public function __construct(
        private PromotionRepositoryInterface $promotions,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeletePromotionInput $input): void
    {
        $promotionId = PromotionId::fromString($input->id);

        $promotion = $this->promotions->find($promotionId);

        if (is_null($promotion)) {
            throw EntityNotFoundException::create('Promotion', $input->id);
        }

        $region = $this->regions->find($promotion->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $promotion->getRegionId()->getValueAsString());
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Promo,
            PermissionAction::Delete,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $promotion = $this->transaction->execute(function () use ($input, $promotionId) {
            $promotion = $this->promotions->lockForUpdate()->find($promotionId);

            if (is_null($promotion)) {
                throw EntityNotFoundException::create('Promotion', $input->id);
            }

            $this->promotions->delete($promotionId);

            return $promotion;
        });

        (new PromotionCrmContext($promotion))->recordDeleted();

        $this->eventDispatcher->dispatchAll([$promotion]);
    }
}
