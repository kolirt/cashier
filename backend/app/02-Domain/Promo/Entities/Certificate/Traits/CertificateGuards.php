<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Certificate\Traits;

use DomainException;

trait CertificateGuards
{
    /**
     * A certificate carries value: the nominal is positive and the balance
     * never exceeds it.
     */
    public function guard(): void
    {
        if ($this->nominal->getValue() < 1) {
            throw new DomainException('Номінал сертифіката має бути більшим за нуль.');
        }

        if ($this->balance->getValue() > $this->nominal->getValue()) {
            throw new DomainException('Баланс сертифіката не може перевищувати номінал.');
        }
    }
}
