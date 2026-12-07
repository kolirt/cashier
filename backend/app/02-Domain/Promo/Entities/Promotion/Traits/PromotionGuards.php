<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Promotion\Traits;

use DomainException;

trait PromotionGuards
{
    /**
     * A promotion must carry at least one localized name.
     */
    public function guard(): void
    {
        if ($this->name->isEmpty()) {
            throw new DomainException('Назва акції повинна містити хоча б одну локаль.');
        }
    }
}
