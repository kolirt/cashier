<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Kitchen\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

/**
 * The external Glovo store (point) identifier of a kitchen — the analogue of
 * the legacy `glovo_stores.glovo_id`. Glovo webhooks address a kitchen by it.
 */
readonly class GlovoStoreId extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 255) {
            throw new DomainException('Ідентифікатор точки Glovo не може перевищувати 255 символів.');
        }
    }
}
