<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Kitchen;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\ShopManagement\Entities\Kitchen\Kitchen;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\GlovoStoreId;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Shared\PaginatedResult;
use Closure;

interface KitchenRepositoryInterface
{
    public function find(KitchenId $id): ?Kitchen;

    public function findByGlovoStoreId(GlovoStoreId $storeId): ?Kitchen;

    /** @return PaginatedResult<Kitchen> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    /** @return list<Kitchen> */
    public function get(): array;

    public function save(Kitchen $kitchen): void;

    public function delete(KitchenId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
