<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\CrmUser;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\UserManagement\Entities\CrmUser\CrmUser;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Shared\PaginatedResult;
use Closure;

interface CrmUserRepositoryInterface
{
    public function find(CrmUserId $id): ?CrmUser;

    public function findBySoftphoneLogin(string $login): ?CrmUser;

    /** @return PaginatedResult<CrmUser> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(CrmUser $user): void;

    public function delete(CrmUserId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
