<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Shop\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

/**
 * Internal shop name (back-office label), not client-facing.
 */
readonly class ShopName extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 255) {
            throw new DomainException('Назва магазину не може перевищувати 255 символів.');
        }
    }
}
