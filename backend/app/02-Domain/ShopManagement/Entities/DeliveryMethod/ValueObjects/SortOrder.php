<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\DeliveryMethod\ValueObjects;

use App\Shared\ValueObjects\ValueObjectInteger;
use DomainException;

readonly class SortOrder extends ValueObjectInteger
{
    public function validate(int $value): void
    {
        if ($value < 0) {
            throw new DomainException('Порядок сортування не може бути від’ємним.');
        }
    }
}
