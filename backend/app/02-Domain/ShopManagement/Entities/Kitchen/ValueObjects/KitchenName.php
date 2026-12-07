<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Kitchen\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

/**
 * Internal kitchen name (back-office label), not client-facing.
 */
readonly class KitchenName extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 255) {
            throw new DomainException('Внутрішня назва кухні не може перевищувати 255 символів.');
        }
    }
}
