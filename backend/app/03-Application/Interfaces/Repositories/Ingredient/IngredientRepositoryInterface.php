<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Ingredient;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\Catalog\Entities\Ingredient\Ingredient;
use App\Domain\Catalog\Entities\Ingredient\ValueObjects\IngredientId;
use App\Shared\PaginatedResult;
use Closure;

interface IngredientRepositoryInterface
{
    public function find(IngredientId $id): ?Ingredient;

    /** @return PaginatedResult<Ingredient> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(Ingredient $ingredient): void;

    public function delete(IngredientId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
