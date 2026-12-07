<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\UpdatePromocode;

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
use App\Domain\Promo\Entities\Promocode\ValueObjects\PromocodeId;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\Flag;
use App\Domain\Promo\ValueObjects\Percent;
use App\Domain\Promo\ValueObjects\PromocodeCode;
use App\Domain\Promo\ValueObjects\UsageLimit;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use DateTimeImmutable;
use Illuminate\Validation\ValidationException;

final readonly class UpdatePromocodeUseCase
{
    public function __construct(
        private PromocodeRepositoryInterface $promocodes,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private PromoRegionGuard $regionGuard,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdatePromocodeInput $input): PromocodeResponse
    {
        $promocodeId = PromocodeId::fromString($input->id);

        $promocode = $this->promocodes->find($promocodeId);

        if (is_null($promocode)) {
            throw EntityNotFoundException::create('Promocode', $input->id);
        }

        $region = $this->regions->find($promocode->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $promocode->getRegionId()->getValueAsString());
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Promo,
            PermissionAction::Update,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        // Every referenced product/category must exist and live in the same
        // region as the promocode (404 / 422 otherwise).
        $this->regionGuard->ensureProducts($input->productIds, $promocode->getRegionId());
        $this->regionGuard->ensureCategories($input->categoryIds, $promocode->getRegionId());

        $code = PromocodeCode::fromString($input->code);

        if ($this->promocodes->existsByCode($promocode->getRegionId(), $code, $promocodeId)) {
            throw ValidationException::withMessages([
                'code' => __('promo.code_taken'),
            ]);
        }

        $promocode = $this->transaction->execute(function () use ($input, $promocodeId, $code) {
            $promocode = $this->promocodes->lockForUpdate()->find($promocodeId);

            if (is_null($promocode)) {
                throw EntityNotFoundException::create('Promocode', $input->id);
            }

            (new PromocodeCrmContext($promocode))
                ->recode($code)
                ->retype(
                    PromocodeType::from($input->type),
                    Percent::optionalFromInt($input->percent),
                    Cents::optionalFromInt($input->amount),
                )
                ->reflag(
                    Flag::fromBool($input->canUsedWithPromotions),
                    Flag::fromBool($input->isUsedOnce),
                    Flag::fromBool($input->isPersonal),
                    Flag::fromBool($input->firstOrderOnly),
                )
                ->relimit(
                    Cents::optionalFromInt($input->minOrderAmount),
                    Cents::optionalFromInt($input->maxDiscount),
                    UsageLimit::optionalFromInt($input->limit),
                )
                ->rewindow(
                    is_null($input->startedAt) ? null : new DateTimeImmutable($input->startedAt),
                    is_null($input->expiredAt) ? null : new DateTimeImmutable($input->expiredAt),
                )
                ->syncProducts(array_map(fn (string $id) => ProductId::fromString($id), $input->productIds))
                ->syncCategories(array_map(fn (string $id) => CategoryId::fromString($id), $input->categoryIds))
                ->recordUpdated();

            $this->promocodes->save($promocode);

            return $promocode;
        });

        $this->eventDispatcher->dispatchAll([$promocode]);

        return PromocodeResponse::fromEntity($promocode);
    }
}
