<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Entities\Order\Traits;

use DomainException;

trait OrderGuards
{
    /**
     * An order carries at least one line, a non-negative total, and a person
     * count of at least one.
     */
    public function guard(): void
    {
        // Aggregator orders may carry only synthetic service lines (delivery,
        // service fee, direct Frontpad codes) with no catalogue variation, so a
        // non-empty aggregator line set also satisfies the "at least one line"
        // rule.
        if ($this->products === [] && empty($this->aggregatorServiceLines)) {
            throw new DomainException('Замовлення повинно містити щонайменше одну позицію.');
        }

        if ($this->personCount < 1) {
            throw new DomainException('Кількість персон має бути щонайменше одна.');
        }

        if ($this->totals->total->getValue() < 0) {
            throw new DomainException('Сума замовлення не може бути від’ємною.');
        }
    }
}
