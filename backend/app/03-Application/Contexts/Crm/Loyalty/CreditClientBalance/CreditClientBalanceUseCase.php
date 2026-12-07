<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\CreditClientBalance;

use App\Application\Contexts\Crm\Loyalty\Shared\BalanceOperationResponse;
use App\Application\Interfaces\Repositories\BalanceType\BalanceTypeRepositoryInterface;
use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Application\Services\LoyaltyLedger;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeId;
use App\Domain\Loyalty\Entities\ClientTransaction\Enums\TransactionType;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use Illuminate\Validation\ValidationException;

final readonly class CreditClientBalanceUseCase
{
    public function __construct(
        private ClientRepositoryInterface $clients,
        private BalanceTypeRepositoryInterface $balanceTypes,
        private RegionRepositoryInterface $regions,
        private LoyaltyLedger $ledger,
        private PermissionCheckerInterface $permissions,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreditClientBalanceInput $input): BalanceOperationResponse
    {
        $clientId = ClientId::fromString($input->clientId);
        $balanceTypeId = BalanceTypeId::fromString($input->balanceTypeId);

        $client = $this->clients->find($clientId);

        if (is_null($client)) {
            throw EntityNotFoundException::create('Client', $input->clientId);
        }

        $balanceType = $this->balanceTypes->find($balanceTypeId);

        if (is_null($balanceType)) {
            throw EntityNotFoundException::create('BalanceType', $input->balanceTypeId);
        }

        $region = $this->regions->find($balanceType->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $balanceType->getRegionId()->getValueAsString());
        }

        if ($region->getShopId()->notEquals($client->getShopId())) {
            throw ValidationException::withMessages(['balance_type_id' => __('loyalty.program_shop_mismatch')]);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Loyalty,
            PermissionAction::Update,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $balance = $this->transaction->execute(
            fn () => $this->ledger->credit(
                clientId: $clientId,
                balanceTypeId: $balanceTypeId,
                amount: Cents::fromInt($input->amount),
                type: TransactionType::ManualCredit,
                source: 'crm',
                note: $input->note,
            ),
        );

        return BalanceOperationResponse::fromBalance($balance);
    }
}
