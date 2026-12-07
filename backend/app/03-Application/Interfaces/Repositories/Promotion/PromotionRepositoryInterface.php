<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Promotion;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\Promo\Entities\Promotion\Promotion;
use App\Domain\Promo\Entities\Promotion\ValueObjects\PromotionId;
use App\Shared\PaginatedResult;
use Closure;

interface PromotionRepositoryInterface
{
    public function find(PromotionId $id): ?Promotion;

    /** @return PaginatedResult<Promotion> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    /** @return list<Promotion> */
    public function get(): array;

    public function save(Promotion $promotion): void;

    public function delete(PromotionId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
