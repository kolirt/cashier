<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\CreatePromocode;

use App\Application\Contexts\Crm\Promo\Shared\PromocodeResponse;
use App\Application\Contexts\Crm\Promo\Shared\PromoRegionGuard;
use App\Application\Interfaces\Repositories\Promocode\PromocodeRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Promo\Entities\Promocode\Contexts\PromocodeCrmContext;
use App\Domain\Promo\Entities\Promocode\Enums\PromocodeType;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\Flag;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\Promo\ValueObjects\Percent;
use App\Domain\Promo\ValueObjects\PromocodeCode;
use App\Domain\Promo\ValueObjects\UsageLimit;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use DateTimeImmutable;
use Illuminate\Validation\ValidationException;

final readonly class CreatePromocodeUseCase
{
    public function __construct(
        private PromocodeRepositoryInterface $promocodes,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private PromoRegionGuard $regionGuard,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreatePromocodeInput $input): PromocodeResponse
    {
        $regionId = RegionId::fromString($input->regionId);

        $region = $this->regions->find($regionId);

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $input->regionId);
        }

        // A promocode is created under a region, so the grant is checked by
        // the region's shop scope OR the region scope itself.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Promo,
            PermissionAction::Create,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        // Every referenced product/category must exist and live in the same
        // region as the promocode (404 / 422 otherwise).
        $this->regionGuard->ensureProducts($input->productIds, $regionId);
        $this->regionGuard->ensureCategories($input->categoryIds, $regionId);

        $code = PromocodeCode::fromString($input->code);

        if ($this->promocodes->existsByCode($regionId, $code)) {
            throw ValidationException::withMessages([
                'code' => __('promo.code_taken'),
            ]);
        }

        $promocode = $this->transaction->execute(function () use ($input, $regionId, $code) {
            $promocode = PromocodeCrmContext::create(
                regionId: $regionId,
                code: $code,
                type: PromocodeType::from($input->type),
                percent: Percent::optionalFromInt($input->percent),
                amount: Cents::optionalFromInt($input->amount),
                canUsedWithPromotions: Flag::fromBool($input->canUsedWithPromotions),
                isUsedOnce: Flag::fromBool($input->isUsedOnce),
                isPersonal: Flag::fromBool($input->isPersonal),
                firstOrderOnly: Flag::fromBool($input->firstOrderOnly),
                minOrderAmount: Cents::optionalFromInt($input->minOrderAmount),
                maxDiscount: Cents::optionalFromInt($input->maxDiscount),
                limit: UsageLimit::optionalFromInt($input->limit),
                startedAt: is_null($input->startedAt) ? null : new DateTimeImmutable($input->startedAt),
                expiredAt: is_null($input->expiredAt) ? null : new DateTimeImmutable($input->expiredAt),
                productIds: array_map(fn (string $id) => ProductId::fromString($id), $input->productIds),
                categoryIds: array_map(fn (string $id) => CategoryId::fromString($id), $input->categoryIds),
                isActive: IsActive::fromBool($input->isActive),
            )->getPromocode();

            $this->promocodes->save($promocode);

            return $promocode;
        });

        $this->eventDispatcher->dispatchAll([$promocode]);

        return PromocodeResponse::fromEntity($promocode);
    }
}
