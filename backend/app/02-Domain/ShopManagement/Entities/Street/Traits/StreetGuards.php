<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Street\Traits;

use DomainException;

trait StreetGuards
{
    /**
     * A street must carry at least one localized name.
     */
    public function guard(): void
    {
        if ($this->name->isEmpty()) {
            throw new DomainException('Назва вулиці повинна містити хоча б одну локаль.');
        }
    }
}
