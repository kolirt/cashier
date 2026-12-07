<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Zone\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

/**
 * Hex colour of the zone polygons on the map, in #RRGGBB form.
 */
readonly class ZoneColor extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (!preg_match('/^#[0-9a-f]{6}$/i', $value)) {
            throw new DomainException('Колір зони має бути у форматі #RRGGBB.');
        }
    }
}
