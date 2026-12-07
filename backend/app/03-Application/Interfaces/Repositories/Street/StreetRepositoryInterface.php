<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Street;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\ShopManagement\Entities\Street\Street;
use App\Domain\ShopManagement\Entities\Street\ValueObjects\StreetId;
use App\Shared\PaginatedResult;
use Closure;

interface StreetRepositoryInterface
{
    public function find(StreetId $id): ?Street;

    /** @return PaginatedResult<Street> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(Street $street): void;

    public function delete(StreetId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
