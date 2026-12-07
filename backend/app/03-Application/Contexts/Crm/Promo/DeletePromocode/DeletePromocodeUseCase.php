<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\DeletePromocode;

use App\Application\Interfaces\Repositories\Promocode\PromocodeRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Promo\Entities\Promocode\Contexts\PromocodeCrmContext;
use App\Domain\Promo\Entities\Promocode\ValueObjects\PromocodeId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeletePromocodeUseCase
{
    public function __construct(
        private PromocodeRepositoryInterface $promocodes,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeletePromocodeInput $input): void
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
            PermissionAction::Delete,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $promocode = $this->transaction->execute(function () use ($input, $promocodeId) {
            $promocode = $this->promocodes->lockForUpdate()->find($promocodeId);

            if (is_null($promocode)) {
                throw EntityNotFoundException::create('Promocode', $input->id);
            }

            $this->promocodes->delete($promocodeId);

            return $promocode;
        });

        (new PromocodeCrmContext($promocode))->recordDeleted();

        $this->eventDispatcher->dispatchAll([$promocode]);
    }
}
