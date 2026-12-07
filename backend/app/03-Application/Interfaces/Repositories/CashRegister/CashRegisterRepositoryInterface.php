<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\CashRegister;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\Fiscal\Entities\CashRegister\CashRegister;
use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Shared\PaginatedResult;
use Closure;

interface CashRegisterRepositoryInterface
{
    public function find(CashRegisterId $id): ?CashRegister;

    /** @return list<CashRegister> */
    public function allActive(): array;

    /** @return PaginatedResult<CashRegister> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(CashRegister $cashRegister): void;

    public function delete(CashRegisterId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
