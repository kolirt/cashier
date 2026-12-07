<?php

declare(strict_types=1);

namespace App\Domain\Catalog\ValueObjects;

use DomainException;

/**
 * External aggregator codes stored as an `{aggregator: code}` map (e.g.
 * `{"glovo": "12345"}`). Persisted as a JSON column, exposed to the API as an
 * object keyed by aggregator slug.
 */
readonly class ExternalCodes
{
    /**
     * @param  array<string, string>  $codes
     */
    public function __construct(protected array $codes)
    {
        foreach ($codes as $aggregator => $code) {
            if (!is_string($aggregator) || $aggregator === '') {
                throw new DomainException('Ключ агрегатора повинен бути непорожнім рядком.');
            }

            if (!is_string($code)) {
                throw new DomainException('Код агрегатора повинен бути рядком.');
            }
        }
    }

    /**
     * @param  array<string, string>  $codes
     */
    public static function fromArray(array $codes): static
    {
        return new static($codes);
    }

    /**
     * @param  array<string, string>|null  $codes
     */
    public static function fromOptionalArray(?array $codes): ?static
    {
        return is_null($codes) ? null : new static($codes);
    }

    public function isEmpty(): bool
    {
        return $this->codes === [];
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return $this->codes;
    }

    public function equals(self $other): bool
    {
        return $this->codes === $other->codes;
    }
}
