<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Category;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\Catalog\Entities\Category\Category;
use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Shared\PaginatedResult;
use Closure;

interface CategoryRepositoryInterface
{
    public function find(CategoryId $id): ?Category;

    /** @return PaginatedResult<Category> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(Category $category): void;

    public function delete(CategoryId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
