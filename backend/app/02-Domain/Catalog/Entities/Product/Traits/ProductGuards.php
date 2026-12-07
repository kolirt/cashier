<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Product\Traits;

use DomainException;

trait ProductGuards
{
    /**
     * A product must carry at least one localized name.
     */
    public function guard(): void
    {
        if ($this->name->isEmpty()) {
            throw new DomainException('Назва товару повинна містити хоча б одну локаль.');
        }
    }
}
