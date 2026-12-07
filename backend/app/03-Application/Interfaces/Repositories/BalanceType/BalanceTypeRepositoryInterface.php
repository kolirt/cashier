<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\BalanceType;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\Loyalty\Entities\BalanceType\BalanceType;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeCode;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeId;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\PaginatedResult;
use Closure;

interface BalanceTypeRepositoryInterface
{
    public function find(BalanceTypeId $id): ?BalanceType;

    public function existsByCode(RegionId $regionId, BalanceTypeCode $code, ?BalanceTypeId $except = null): bool;

    /** @return list<BalanceType> */
    public function activeForRegion(RegionId $regionId): array;

    /** @return PaginatedResult<BalanceType> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(BalanceType $balanceType): void;

    public function delete(BalanceTypeId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
