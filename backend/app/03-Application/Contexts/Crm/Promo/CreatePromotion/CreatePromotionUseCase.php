<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\CreatePromotion;

use App\Application\Contexts\Crm\Promo\Shared\PromoRegionGuard;
use App\Application\Contexts\Crm\Promo\Shared\PromotionResponse;
use App\Application\Interfaces\Repositories\Promotion\PromotionRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Promo\Entities\Promotion\Contexts\PromotionCrmContext;
use App\Domain\Promo\ValueObjects\GroupKey;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\Promo\ValueObjects\NthNumber;
use App\Domain\Promo\ValueObjects\Percent;
use App\Domain\Promo\ValueObjects\PromotionSchedule;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;

final readonly class CreatePromotionUseCase
{
    public function __construct(
        private PromotionRepositoryInterface $promotions,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private PromoRegionGuard $regionGuard,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreatePromotionInput $input): PromotionResponse
    {
        $regionId = RegionId::fromString($input->regionId);

        $region = $this->regions->find($regionId);

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $input->regionId);
        }

        // A promotion is created under a region, so the grant is checked by the
        // region's shop scope OR the region scope itself.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Promo,
            PermissionAction::Create,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        // Every referenced category must exist and live in the same region as
        // the promotion (404 / 422 otherwise).
        $this->regionGuard->ensureCategories($input->categoryIds, $regionId);

        $promotion = $this->transaction->execute(function () use ($input, $regionId) {
            $promotion = PromotionCrmContext::create(
                regionId: $regionId,
                name: TranslatableString::fromArray($input->name),
                nth: NthNumber::fromInt($input->nth),
                percent: Percent::fromInt($input->percent),
                categoryIds: array_map(fn (string $id) => CategoryId::fromString($id), $input->categoryIds),
                schedule: PromotionSchedule::fromOptionalArray($input->schedule),
                groupKey: GroupKey::fromOptionalString($input->groupKey),
                isActive: IsActive::fromBool($input->isActive),
            )->getPromotion();

            $this->promotions->save($promotion);

            return $promotion;
        });

        $this->eventDispatcher->dispatchAll([$promotion]);

        return PromotionResponse::fromEntity($promotion);
    }
}
