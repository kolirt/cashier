<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Category\Traits;

use DomainException;

trait CategoryGuards
{
    /**
     * A category must carry at least one localized name.
     */
    public function guard(): void
    {
        if ($this->name->isEmpty()) {
            throw new DomainException('Назва категорії повинна містити хоча б одну локаль.');
        }
    }
}
