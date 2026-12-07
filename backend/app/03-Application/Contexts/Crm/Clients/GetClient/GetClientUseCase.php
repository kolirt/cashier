<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Clients\GetClient;

use App\Application\Contexts\Crm\Clients\Shared\ClientResponse;
use App\Application\Interfaces\Repositories\BalanceType\BalanceTypeRepositoryInterface;
use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientAddress\ClientAddressRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientBalance\ClientBalanceRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientReceiver\ClientReceiverRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientTransaction\ClientTransactionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Loyalty\Entities\ClientBalance\ClientBalance;
use App\Domain\Loyalty\Entities\ClientTransaction\ClientTransaction;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetClientUseCase
{
    public function __construct(
        private ClientRepositoryInterface $clients,
        private ClientAddressRepositoryInterface $addresses,
        private ClientReceiverRepositoryInterface $receivers,
        private ClientBalanceRepositoryInterface $balances,
        private ClientTransactionRepositoryInterface $transactions,
        private BalanceTypeRepositoryInterface $balanceTypes,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetClientInput $input): ClientDetailResponse
    {
        $clientId = ClientId::fromString($input->id);

        $client = $this->clients->find($clientId);

        if (is_null($client)) {
            throw EntityNotFoundException::create('Client', $input->id);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Clients,
            PermissionAction::View,
            scopeShopId: $client->getShopId(),
        );

        return new ClientDetailResponse(
            client: ClientResponse::fromEntity($client),
            addresses: $this->addresses->forClient($clientId),
            receivers: $this->receivers->forClient($clientId),
            balances: array_map(
                fn (ClientBalance $balance) => $this->mapBalance($balance),
                $this->balances->forClient($clientId),
            ),
            transactions: array_map(
                fn (ClientTransaction $transaction) => $this->mapTransaction($transaction),
                $this->transactions->latestForClient($clientId, 20),
            ),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function mapBalance(ClientBalance $balance): array
    {
        $balanceType = $this->balanceTypes->find($balance->getBalanceTypeId());

        return [
            'balance_type_id' => $balance->getBalanceTypeId()->getValueAsString(),
            'code' => $balanceType?->getCode()->getValue(),
            'name' => $balanceType?->getName()->toArray(),
            'balance' => $balance->getBalance()->getValue(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapTransaction(ClientTransaction $transaction): array
    {
        return [
            'id' => $transaction->getId()->getValueAsString(),
            'type' => $transaction->getType()->getValue(),
            'amount' => $transaction->getAmount()->getValue(),
            'balance_after' => $transaction->getBalanceAfter()->getValue(),
            'order_id' => $transaction->getOrderId()?->getValueAsString(),
            'source' => $transaction->getSource()?->getValue(),
            'note' => $transaction->getNote()?->getValue(),
            'createdAt' => $transaction->getCreatedAt()->format('c'),
        ];
    }
}
