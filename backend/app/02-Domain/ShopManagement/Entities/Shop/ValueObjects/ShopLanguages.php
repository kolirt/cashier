<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Shop\ValueObjects;

use DomainException;

/**
 * The ordered list of locales a shop publishes content in. The first locale is
 * the shop's default language. Must never be empty.
 */
readonly class ShopLanguages
{
    /** @var list<string> */
    protected array $locales;

    /**
     * @param  list<string>  $locales
     */
    public function __construct(array $locales)
    {
        $normalized = [];

        foreach ($locales as $locale) {
            if (!is_string($locale)) {
                throw new DomainException('Код мови повинен бути рядком.');
            }

            $code = strtolower(trim($locale));

            if ($code === '') {
                throw new DomainException('Код мови не може бути порожнім.');
            }

            if (!in_array($code, $normalized, true)) {
                $normalized[] = $code;
            }
        }

        if ($normalized === []) {
            throw new DomainException('Список мов магазину не може бути порожнім.');
        }

        $this->locales = $normalized;
    }

    /**
     * @param  list<string>  $locales
     */
    public static function fromArray(array $locales): self
    {
        return new self($locales);
    }

    public function default(): string
    {
        return $this->locales[0];
    }

    public function contains(string $locale): bool
    {
        return in_array(strtolower(trim($locale)), $this->locales, true);
    }

    /**
     * @return list<string>
     */
    public function toArray(): array
    {
        return $this->locales;
    }

    public function equals(self $other): bool
    {
        return $this->locales === $other->locales;
    }
}
