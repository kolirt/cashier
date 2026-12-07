<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\CallCenter\GetClientCard;

use App\Application\Contexts\Crm\Clients\Shared\ClientResponse;
use App\Application\Interfaces\Repositories\BalanceType\BalanceTypeRepositoryInterface;
use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientAddress\ClientAddressRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientBalance\ClientBalanceRepositoryInterface;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientPhone;
use App\Domain\Loyalty\Entities\ClientBalance\ClientBalance;
use App\Domain\Ordering\Entities\Order\Order;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;

/**
 * Operator client-card lookup by phone. Gated by the call-center section
 * (View). Resolves the client within the given shop; a caller with no record
 * yields `client: null` (a new client) while still echoing the phone so the
 * operator can start a guest order.
 */
final readonly class GetClientCardUseCase
{
    public function __construct(
        private ClientRepositoryInterface $clients,
        private ClientAddressRepositoryInterface $addresses,
        private ClientBalanceRepositoryInterface $balances,
        private BalanceTypeRepositoryInterface $balanceTypes,
        private OrderRepositoryInterface $orders,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetClientCardInput $input): ClientCardResponse
    {
        $shopId = ShopId::fromString($input->shopId);

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::CallCenter,
            PermissionAction::View,
            scopeShopId: $shopId,
        );

        $client = $this->clients->findByPhone($shopId, ClientPhone::fromString($input->phone));

        if (is_null($client)) {
            return new ClientCardResponse(
                phone: $input->phone,
                client: null,
                addresses: [],
                balances: [],
                orders: [],
            );
        }

        $clientId = $client->getId();

        return new ClientCardResponse(
            phone: $input->phone,
            client: ClientResponse::fromEntity($client),
            addresses: $this->addresses->forClient($clientId),
            balances: array_map(
                fn (ClientBalance $balance) => $this->mapBalance($balance),
                $this->balances->forClient($clientId),
            ),
            orders: array_map(
                fn (Order $order) => $this->mapOrder($order),
                $this->orders->recentForClient($clientId, 10),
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
    private function mapOrder(Order $order): array
    {
        return [
            'id' => $order->getId()->getValueAsString(),
            'frontpad_number' => $order->getFrontpadNumber(),
            'status' => $order->getStatus()->getValue(),
            'payment_status' => $order->getPaymentStatus()->getValue(),
            'total' => $order->getTotals()->total->getValue(),
            'createdAt' => $order->getCreatedAt()->format('c'),
        ];
    }
}
