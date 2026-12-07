<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Option;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\Catalog\Entities\Option\Option;
use App\Domain\Catalog\Entities\Option\ValueObjects\OptionId;
use App\Shared\PaginatedResult;
use Closure;

interface OptionRepositoryInterface
{
    public function find(OptionId $id): ?Option;

    /** @return PaginatedResult<Option> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(Option $option): void;

    public function delete(OptionId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
