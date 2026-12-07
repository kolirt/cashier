<?php

declare(strict_types=1);

namespace App\Domain\Promo\ValueObjects;

use App\Shared\ValueObjects\ValueObjectInteger;
use DomainException;

readonly class UsageCount extends ValueObjectInteger
{
    public function validate(int $value): void
    {
        if ($value < 0) {
            throw new DomainException('Лічильник використань не може бути від’ємним.');
        }
    }
}
