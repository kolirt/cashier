<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Kitchen\Traits;

use DomainException;

trait KitchenGuards
{
    /**
     * A kitchen must carry a non-empty internal name.
     */
    public function guard(): void
    {
        if ($this->name->getValue() === '') {
            throw new DomainException('Внутрішня назва кухні не може бути порожньою.');
        }
    }
}
