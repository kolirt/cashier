<?php

declare(strict_types=1);

namespace App\Domain\Loyalty\Entities\ClientBalance\Traits;

use App\Domain\Promo\ValueObjects\Cents;
use DomainException;

trait ClientBalanceGuards
{
    /**
     * Debiting more than the standing balance is a domain violation.
     */
    public function guardSufficientFor(Cents $amount): void
    {
        if ($amount->getValue() > $this->balance->getValue()) {
            throw new DomainException('Недостатньо бонусів на рахунку клієнта.');
        }
    }
}
