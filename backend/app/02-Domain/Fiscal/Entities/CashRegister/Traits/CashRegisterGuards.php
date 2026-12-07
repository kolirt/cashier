<?php

declare(strict_types=1);

namespace App\Domain\Fiscal\Entities\CashRegister\Traits;

use DomainException;

trait CashRegisterGuards
{
    public function guard(): void
    {
        if (trim($this->name) === '') {
            throw new DomainException('Назва каси не може бути порожньою.');
        }
    }
}
