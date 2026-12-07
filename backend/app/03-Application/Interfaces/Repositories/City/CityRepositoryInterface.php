<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\City;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\ShopManagement\Entities\City\City;
use App\Domain\ShopManagement\Entities\City\ValueObjects\CityId;
use App\Shared\PaginatedResult;
use Closure;

interface CityRepositoryInterface
{
    public function find(CityId $id): ?City;

    /** @return PaginatedResult<City> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(City $city): void;

    public function delete(CityId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
