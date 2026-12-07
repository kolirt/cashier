<?php

declare(strict_types=1);

namespace App\Domain\Content\Entities\Page\Traits;

use DomainException;

trait PageGuards
{
    /**
     * A page must carry at least one localized title.
     */
    public function guard(): void
    {
        if ($this->title->isEmpty()) {
            throw new DomainException('Назва сторінки повинна містити хоча б одну локаль.');
        }
    }
}
