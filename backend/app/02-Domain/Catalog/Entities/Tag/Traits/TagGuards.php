<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Tag\Traits;

use DomainException;

trait TagGuards
{
    /**
     * A tag must carry at least one localized name.
     */
    public function guard(): void
    {
        if ($this->name->isEmpty()) {
            throw new DomainException('Назва тегу повинна містити хоча б одну локаль.');
        }
    }
}
