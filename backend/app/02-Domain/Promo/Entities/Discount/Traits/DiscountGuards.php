<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Discount\Traits;

use DomainException;

trait DiscountGuards
{
    /**
     * When both window boundaries are set, the window must be ordered.
     */
    public function guard(): void
    {
        if (!is_null($this->startAt) && !is_null($this->endAt) && $this->startAt >= $this->endAt) {
            throw new DomainException('Початок вікна знижки має бути раніше за його завершення.');
        }
    }
}
