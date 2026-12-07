<?php

declare(strict_types=1);

namespace App\Shared\ValueObjects;

use DomainException;
use JsonException;

/**
 * A multilingual string stored as a `{locale: value}` map. The canonical value
 * object for every client-facing translatable name in the system (region names,
 * catalog titles, …). Persisted as a JSON column, exposed to the API as an
 * object keyed by locale.
 */
readonly class TranslatableString
{
    /**
     * @param  array<string, string>  $translations
     */
    public function __construct(protected array $translations)
    {
        foreach ($translations as $locale => $value) {
            if (!is_string($locale) || $locale === '') {
                throw new DomainException('Локаль перекладу повинна бути непорожнім рядком.');
            }

            if (!is_string($value)) {
                throw new DomainException('Значення перекладу повинно бути рядком.');
            }
        }
    }

    /**
     * @param  array<string, string>  $translations
     */
    public static function fromArray(array $translations): static
    {
        return new static($translations);
    }

    /**
     * @param  array<string, string>|null  $translations
     */
    public static function fromOptionalArray(?array $translations): ?static
    {
        return is_null($translations) ? null : new static($translations);
    }

    public static function fromJson(string $json): static
    {
        try {
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new DomainException('Неможливо розібрати JSON перекладу: '.$e->getMessage());
        }

        if (!is_array($decoded)) {
            throw new DomainException('JSON перекладу повинен бути об’єктом локалей.');
        }

        return new static($decoded);
    }

    public function get(string $locale, ?string $fallback = null): ?string
    {
        if (array_key_exists($locale, $this->translations)) {
            return $this->translations[$locale];
        }

        if (!is_null($fallback) && array_key_exists($fallback, $this->translations)) {
            return $this->translations[$fallback];
        }

        return null;
    }

    public function has(string $locale): bool
    {
        return array_key_exists($locale, $this->translations);
    }

    public function isEmpty(): bool
    {
        return $this->translations === [];
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return $this->translations;
    }

    public function toJson(): string
    {
        return json_encode($this->translations, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    public function equals(self $other): bool
    {
        return $this->translations === $other->translations;
    }
}
