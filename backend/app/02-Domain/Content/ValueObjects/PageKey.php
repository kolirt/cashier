<?php

declare(strict_types=1);

namespace App\Domain\Content\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

/**
 * A machine key of a page or a block ('home', 'banner', ...): unique within
 * its parent, slug-like, stable across locales.
 */
readonly class PageKey extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (!preg_match('/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/', $value)) {
            throw new DomainException('Ключ сторінки має складатися з малих латинських літер, цифр, дефісів і підкреслень.');
        }

        if (strlen($value) > 64) {
            throw new DomainException('Ключ сторінки не може перевищувати 64 символи.');
        }
    }
}
