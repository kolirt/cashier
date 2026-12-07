<?php

declare(strict_types=1);

namespace App\Domain\Clients\Entities\Client\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

final readonly class ClientEmail extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 255) {
            throw new DomainException('Email клієнта не може перевищувати 255 символів.');
        }

        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Email клієнта не є коректною адресою.');
        }
    }
}
