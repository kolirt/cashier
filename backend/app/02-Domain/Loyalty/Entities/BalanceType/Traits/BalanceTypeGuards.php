<?php

declare(strict_types=1);

namespace App\Domain\Loyalty\Entities\BalanceType\Traits;

use DomainException;

trait BalanceTypeGuards
{
    public function guard(): void
    {
        if ($this->name->isEmpty()) {
            throw new DomainException('Назва бонусної програми не може бути порожньою.');
        }
    }
}
