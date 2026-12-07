<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\DeliveryMethod;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\ShopManagement\Entities\DeliveryMethod\DeliveryMethod;
use App\Domain\ShopManagement\Entities\DeliveryMethod\ValueObjects\DeliveryMethodId;
use App\Shared\PaginatedResult;
use Closure;

interface DeliveryMethodRepositoryInterface
{
    public function find(DeliveryMethodId $id): ?DeliveryMethod;

    /** @return PaginatedResult<DeliveryMethod> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(DeliveryMethod $deliveryMethod): void;

    public function delete(DeliveryMethodId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
