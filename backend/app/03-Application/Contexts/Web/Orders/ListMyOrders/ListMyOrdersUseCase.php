<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Orders\ListMyOrders;

use App\Application\Contexts\Web\Orders\Shared\OrderResponse;
use App\Application\Interfaces\Repositories\Order\Criteria\OrderClientCriteria;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Domain\Ordering\Entities\Order\Order;

/**
 * List the authenticated client's own orders (storefront cabinet).
 */
final readonly class ListMyOrdersUseCase
{
    public function __construct(
        private OrderRepositoryInterface $orders,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(string $clientId, int $page, int $perPage): array
    {
        $result = $this->orders
            ->withCriteria(new OrderClientCriteria($clientId))
            ->paginate($page, $perPage);

        return [
            'items' => array_map(
                static fn (Order $order) => OrderResponse::fromEntity($order)->toArray(),
                $result->items,
            ),
            'total' => $result->total,
            'page' => $result->page,
            'perPage' => $result->perPage,
            'lastPage' => $result->lastPage(),
        ];
    }
}
