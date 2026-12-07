<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Order;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Ordering\Entities\Order\Order;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;
use App\Shared\PaginatedResult;
use Closure;

interface OrderRepositoryInterface
{
    public function find(OrderId $id): ?Order;

    public function findByFrontpadId(string $frontpadId): ?Order;

    public function countForClient(ClientId $clientId): int;

    /**
     * The client's most recent orders (newest first), capped at $limit.
     *
     * @return list<Order>
     */
    public function recentForClient(ClientId $clientId, int $limit): array;

    public function clientUsedPromocode(ClientId $clientId, string $code): bool;

    /** @return PaginatedResult<Order> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(Order $order): void;

    public function delete(OrderId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
