<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Orders\GetOrder;

use App\Application\Contexts\Web\Orders\Shared\OrderResponse;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;
use App\Shared\Exceptions\EntityNotFoundException;

/**
 * Fetch a single order for its owning client (the storefront cabinet). An order
 * that belongs to another client is reported as not found.
 */
final readonly class GetOrderUseCase
{
    public function __construct(
        private OrderRepositoryInterface $orders,
    ) {}

    public function execute(string $orderId, string $clientId): OrderResponse
    {
        $order = $this->orders->find(OrderId::fromString($orderId));

        $owner = $order?->getClientId();

        if (is_null($order) || is_null($owner) || $owner->notEquals(ClientId::fromString($clientId))) {
            throw EntityNotFoundException::create('Order', $orderId);
        }

        return OrderResponse::fromEntity($order);
    }
}
