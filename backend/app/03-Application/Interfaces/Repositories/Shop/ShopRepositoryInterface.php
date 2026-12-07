<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Shop;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\ShopManagement\Entities\Shop\Shop;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopDomain;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\PaginatedResult;
use Closure;

interface ShopRepositoryInterface
{
    public function find(ShopId $id): ?Shop;

    public function findByDomain(ShopDomain $domain): ?Shop;

    public function existsByDomain(ShopDomain $domain, ?ShopId $exceptId = null): bool;

    /** @return PaginatedResult<Shop> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(Shop $shop): void;

    public function delete(ShopId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
