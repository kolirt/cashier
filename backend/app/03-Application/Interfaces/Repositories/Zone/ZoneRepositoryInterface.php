<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Zone;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneId;
use App\Domain\ShopManagement\Entities\Zone\Zone;
use App\Shared\PaginatedResult;
use Closure;

interface ZoneRepositoryInterface
{
    public function find(ZoneId $id): ?Zone;

    /** @return PaginatedResult<Zone> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    /** @return list<Zone> */
    public function get(): array;

    public function save(Zone $zone): void;

    public function delete(ZoneId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
