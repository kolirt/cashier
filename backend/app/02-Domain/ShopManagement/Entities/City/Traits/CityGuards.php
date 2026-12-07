<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\City\Traits;

use DomainException;

trait CityGuards
{
    /**
     * A city must carry at least one localized name.
     */
    public function guard(): void
    {
        if ($this->name->isEmpty()) {
            throw new DomainException('Назва міста повинна містити хоча б одну локаль.');
        }
    }
}
