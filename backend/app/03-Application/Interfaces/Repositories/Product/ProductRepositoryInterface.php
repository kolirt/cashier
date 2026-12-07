<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Product;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\Catalog\Entities\Product\Product;
use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Shared\PaginatedResult;
use Closure;

interface ProductRepositoryInterface
{
    public function find(ProductId $id): ?Product;

    /** @return PaginatedResult<Product> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(Product $product): void;

    public function delete(ProductId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
