<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\UpdatePromotion;

use App\Application\Contexts\Crm\Promo\Shared\PromoRegionGuard;
use App\Application\Contexts\Crm\Promo\Shared\PromotionResponse;
use App\Application\Interfaces\Repositories\Promotion\PromotionRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Promo\Entities\Promotion\Contexts\PromotionCrmContext;
use App\Domain\Promo\Entities\Promotion\ValueObjects\PromotionId;
use App\Domain\Promo\ValueObjects\GroupKey;
use App\Domain\Promo\ValueObjects\NthNumber;
use App\Domain\Promo\ValueObjects\Percent;
use App\Domain\Promo\ValueObjects\PromotionSchedule;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;

final readonly class UpdatePromotionUseCase
{
    public function __construct(
        private PromotionRepositoryInterface $promotions,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private PromoRegionGuard $regionGuard,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdatePromotionInput $input): PromotionResponse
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
            PermissionAction::Update,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        // Every referenced category must exist and live in the same region as
        // the promotion (404 / 422 otherwise).
        $this->regionGuard->ensureCategories($input->categoryIds, $promotion->getRegionId());

        $promotion = $this->transaction->execute(function () use ($input, $promotionId) {
            $promotion = $this->promotions->lockForUpdate()->find($promotionId);

            if (is_null($promotion)) {
                throw EntityNotFoundException::create('Promotion', $input->id);
            }

            (new PromotionCrmContext($promotion))
                ->rename(TranslatableString::fromArray($input->name))
                ->reconfigure(NthNumber::fromInt($input->nth), Percent::fromInt($input->percent))
                ->recategorize(array_map(fn (string $id) => CategoryId::fromString($id), $input->categoryIds))
                ->reschedule(PromotionSchedule::fromOptionalArray($input->schedule))
                ->regroup(GroupKey::fromOptionalString($input->groupKey))
                ->recordUpdated();

            $this->promotions->save($promotion);

            return $promotion;
        });

        $this->eventDispatcher->dispatchAll([$promotion]);

        return PromotionResponse::fromEntity($promotion);
    }
}
