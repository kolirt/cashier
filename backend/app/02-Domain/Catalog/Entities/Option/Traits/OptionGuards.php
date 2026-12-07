<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Option\Traits;

use DomainException;

trait OptionGuards
{
    /**
     * An option must carry at least one localized name.
     */
    public function guard(): void
    {
        if ($this->name->isEmpty()) {
            throw new DomainException('Назва опції повинна містити хоча б одну локаль.');
        }
    }
}
