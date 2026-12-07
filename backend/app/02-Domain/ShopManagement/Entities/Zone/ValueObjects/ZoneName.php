<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Zone\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

/**
 * Internal zone name (back-office label), not client-facing.
 */
readonly class ZoneName extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 255) {
            throw new DomainException('Назва зони не може перевищувати 255 символів.');
        }
    }
}
