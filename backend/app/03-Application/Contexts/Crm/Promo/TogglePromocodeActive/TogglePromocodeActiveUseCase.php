<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\TogglePromocodeActive;

use App\Application\Contexts\Crm\Promo\Shared\PromocodeResponse;
use App\Application\Interfaces\Repositories\Promocode\PromocodeRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Promo\Entities\Promocode\Contexts\PromocodeCrmContext;
use App\Domain\Promo\Entities\Promocode\ValueObjects\PromocodeId;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class TogglePromocodeActiveUseCase
{
    public function __construct(
        private PromocodeRepositoryInterface $promocodes,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(TogglePromocodeActiveInput $input): PromocodeResponse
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

        $promocode = $this->transaction->execute(function () use ($input, $promocodeId) {
            $promocode = $this->promocodes->lockForUpdate()->find($promocodeId);

            if (is_null($promocode)) {
                throw EntityNotFoundException::create('Promocode', $input->id);
            }

            (new PromocodeCrmContext($promocode))
                ->setActive(IsActive::fromBool(!$promocode->getIsActive()->getValue()))
                ->recordUpdated();

            $this->promocodes->save($promocode);

            return $promocode;
        });

        $this->eventDispatcher->dispatchAll([$promocode]);

        return PromocodeResponse::fromEntity($promocode);
    }
}
