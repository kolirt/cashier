<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\DeliveryMethod\Traits;

use DomainException;

trait DeliveryMethodGuards
{
    /**
     * A delivery method must carry at least one localized name.
     */
    public function guard(): void
    {
        if ($this->name->isEmpty()) {
            throw new DomainException('Назва методу доставки повинна містити хоча б одну локаль.');
        }
    }
}
