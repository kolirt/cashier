<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Region\Traits;

use DomainException;

trait RegionGuards
{
    /**
     * A region must carry at least one localized name.
     */
    public function guard(): void
    {
        if ($this->name->isEmpty()) {
            throw new DomainException('Назва регіону повинна містити хоча б одну локаль.');
        }
    }
}
