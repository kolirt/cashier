<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Region;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\ShopManagement\Entities\Region\Region;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\PaginatedResult;
use Closure;

interface RegionRepositoryInterface
{
    public function find(RegionId $id): ?Region;

    /** @return PaginatedResult<Region> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    /** @return list<Region> */
    public function get(): array;

    public function save(Region $region): void;

    public function delete(RegionId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
