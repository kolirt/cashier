<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Shop\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

/**
 * The shop's primary storefront domain (e.g. `pizza.example.com`). The API
 * domain is derived as `api.{domain}` and is not stored separately.
 */
readonly class ShopDomain extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 255) {
            throw new DomainException('Домен не може перевищувати 255 символів.');
        }

        if (!preg_match('/^(?=.{1,253}$)([a-z0-9](-?[a-z0-9])*)(\.[a-z0-9](-?[a-z0-9])*)+$/i', $value)) {
            throw new DomainException('Домен має некоректний формат.');
        }
    }

    /**
     * The derived API host for this domain: `api.{domain}`.
     */
    public function apiDomain(): string
    {
        return 'api.'.$this->value;
    }
}
