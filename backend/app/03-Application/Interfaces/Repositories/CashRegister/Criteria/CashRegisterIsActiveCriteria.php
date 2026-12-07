<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\CashRegister\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class CashRegisterIsActiveCriteria implements CriteriaInterface
{
    public function __construct(
        public bool $isActive,
    ) {}
}
