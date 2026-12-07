<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\FiscalCondition;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\Fiscal\Entities\FiscalCondition\FiscalCondition;
use App\Domain\Fiscal\Entities\FiscalCondition\ValueObjects\FiscalConditionId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\PaginatedResult;
use Closure;

interface FiscalConditionRepositoryInterface
{
    public function find(FiscalConditionId $id): ?FiscalCondition;

    /**
     * The single condition matching a shop + origin payment type + Frontpad
     * status, or null when no rule applies.
     */
    public function findMatch(ShopId $shopId, string $paymentType, string $frontpadStatus): ?FiscalCondition;

    public function existsUnique(
        ShopId $shopId,
        string $paymentType,
        string $frontpadStatus,
        ?FiscalConditionId $except = null,
    ): bool;

    /** @return PaginatedResult<FiscalCondition> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(FiscalCondition $condition): void;

    public function delete(FiscalConditionId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
