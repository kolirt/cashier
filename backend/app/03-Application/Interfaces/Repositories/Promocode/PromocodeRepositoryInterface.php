<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Promocode;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\Promo\Entities\Promocode\Promocode;
use App\Domain\Promo\Entities\Promocode\ValueObjects\PromocodeId;
use App\Domain\Promo\ValueObjects\PromocodeCode;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\PaginatedResult;
use Closure;

interface PromocodeRepositoryInterface
{
    public function find(PromocodeId $id): ?Promocode;

    public function findByCode(RegionId $regionId, PromocodeCode $code): ?Promocode;

    public function existsByCode(RegionId $regionId, PromocodeCode $code, ?PromocodeId $except = null): bool;

    /** @return PaginatedResult<Promocode> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(Promocode $promocode): void;

    public function delete(PromocodeId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
