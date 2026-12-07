<?php

declare(strict_types=1);

namespace App\Domain\Catalog\ValueObjects;

use App\Shared\ValueObjects\ValueObjectInteger;
use DomainException;

readonly class FrontpadId extends ValueObjectInteger
{
    public function validate(int $value): void
    {
        if ($value < 0) {
            throw new DomainException('Ідентифікатор Frontpad не може бути від’ємним.');
        }
    }
}
