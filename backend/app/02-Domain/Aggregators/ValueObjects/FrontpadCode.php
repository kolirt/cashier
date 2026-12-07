<?php

declare(strict_types=1);

namespace App\Domain\Aggregators\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

/**
 * A Frontpad article code used directly (not through a catalog variation) —
 * either a mapping override or a service-position code (delivery, surcharge,
 * service fee, default product) configured per shop.
 */
readonly class FrontpadCode extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 50) {
            throw new DomainException('Код Frontpad не може перевищувати 50 символів.');
        }
    }
}
