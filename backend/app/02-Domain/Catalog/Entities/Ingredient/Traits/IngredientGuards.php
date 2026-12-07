<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Ingredient\Traits;

use DomainException;

trait IngredientGuards
{
    /**
     * An ingredient must carry at least one localized name.
     */
    public function guard(): void
    {
        if ($this->name->isEmpty()) {
            throw new DomainException('Назва інгредієнта повинна містити хоча б одну локаль.');
        }
    }
}
