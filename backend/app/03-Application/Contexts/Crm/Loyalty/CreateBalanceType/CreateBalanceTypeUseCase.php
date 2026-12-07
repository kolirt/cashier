<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\CreateBalanceType;

use App\Application\Contexts\Crm\Loyalty\Shared\BalanceTypeResponse;
use App\Application\Interfaces\Repositories\BalanceType\BalanceTypeRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Loyalty\Entities\BalanceType\Contexts\BalanceTypeCrmContext;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeCode;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\OrderRewardPercent;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\WithdrawRate;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;
use Illuminate\Validation\ValidationException;

final readonly class CreateBalanceTypeUseCase
{
    public function __construct(
        private BalanceTypeRepositoryInterface $balanceTypes,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateBalanceTypeInput $input): BalanceTypeResponse
    {
        $regionId = RegionId::fromString($input->regionId);

        $region = $this->regions->find($regionId);

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $input->regionId);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Loyalty,
            PermissionAction::Create,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $code = BalanceTypeCode::fromString($input->code);

        if ($this->balanceTypes->existsByCode($regionId, $code)) {
            throw ValidationException::withMessages(['code' => __('loyalty.code_taken')]);
        }

        $balanceType = $this->transaction->execute(function () use ($input, $regionId, $code) {
            $balanceType = BalanceTypeCrmContext::create(
                regionId: $regionId,
                name: TranslatableString::fromArray($input->name),
                code: $code,
                orderRewardPercent: OrderRewardPercent::fromInt($input->orderRewardPercent),
                withdrawRate: WithdrawRate::fromInt($input->withdrawRate),
                isActive: IsActive::fromBool($input->isActive),
            )->getBalanceType();

            $this->balanceTypes->save($balanceType);

            return $balanceType;
        });

        $this->eventDispatcher->dispatchAll([$balanceType]);

        return BalanceTypeResponse::fromEntity($balanceType);
    }
}
