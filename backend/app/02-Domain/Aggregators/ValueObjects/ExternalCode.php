<?php

declare(strict_types=1);

namespace App\Domain\Aggregators\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

/**
 * An external identifier coming from an aggregator: a product/attribute id in a
 * mapping, or an order code (`order_code`) on an incoming order.
 */
readonly class ExternalCode extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 255) {
            throw new DomainException('Зовнішній код не може перевищувати 255 символів.');
        }
    }
}
