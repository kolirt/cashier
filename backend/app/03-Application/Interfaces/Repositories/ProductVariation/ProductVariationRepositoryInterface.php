<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\ProductVariation;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\Catalog\Entities\ProductVariation\ProductVariation;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Shared\PaginatedResult;
use Closure;

interface ProductVariationRepositoryInterface
{
    public function find(ProductVariationId $id): ?ProductVariation;

    /** @return PaginatedResult<ProductVariation> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(ProductVariation $productVariation): void;

    public function delete(ProductVariationId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
