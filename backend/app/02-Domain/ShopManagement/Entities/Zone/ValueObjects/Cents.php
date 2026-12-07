<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Zone\ValueObjects;

use App\Shared\ValueObjects\ValueObjectInteger;
use DomainException;

/**
 * A monetary amount in cents (kopiykas). Non-negative by definition.
 */
readonly class Cents extends ValueObjectInteger
{
    public function validate(int $value): void
    {
        if ($value < 0) {
            throw new DomainException('Грошова сума не може бути від’ємною.');
        }
    }
}
