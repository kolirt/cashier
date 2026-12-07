<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Discount;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\Promo\Entities\Discount\Discount;
use App\Domain\Promo\Entities\Discount\ValueObjects\DiscountId;
use App\Shared\PaginatedResult;
use Closure;

interface DiscountRepositoryInterface
{
    public function find(DiscountId $id): ?Discount;

    /** @return PaginatedResult<Discount> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    /** @return list<Discount> */
    public function get(): array;

    public function save(Discount $discount): void;

    public function delete(DiscountId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
