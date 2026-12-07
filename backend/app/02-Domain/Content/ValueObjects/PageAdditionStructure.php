<?php

declare(strict_types=1);

namespace App\Domain\Content\ValueObjects;

use App\Domain\Content\Enums\PageFieldType;
use DomainException;

/**
 * The field schema of a page block (port of the medis PageAdditionStructure):
 * a map of field key => {label, type, rules, cast}. The CRM editor renders a
 * form from it and the backend generates Laravel validation from `rules`.
 *
 * Adaptations vs medis:
 * - `rules` accepts ONLY a Laravel rule string or a list of rule strings —
 *   never class names (no dynamic instantiation of rule objects).
 * - MULTILINGUAL DATA: a field whose type is text (input, textarea) and whose
 *   `cast` is null stores its value as a `{locale: value}` map; every other
 *   field (files, booleans, selects, cast scalars) stores the raw value as-is.
 *   `isTranslatable()` is the single source of that decision.
 */
readonly class PageAdditionStructure
{
    private const CASTS = ['int', 'integer', 'bool', 'boolean'];

    /**
     * @param  array<string, array{label: string, type: string, rules: string|list<string>, cast?: string|null}>  $fields
     */
    public function __construct(protected array $fields)
    {
        if ($fields === []) {
            throw new DomainException('Схема блока повинна містити хоча б одне поле.');
        }

        foreach ($fields as $key => $field) {
            if (!is_string($key) || !preg_match('/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/', $key)) {
                throw new DomainException('Ключ поля схеми має складатися з малих латинських літер, цифр, дефісів і підкреслень.');
            }

            if (!is_array($field)) {
                throw new DomainException("Опис поля [{$key}] має бути об’єктом.");
            }

            $label = $field['label'] ?? null;

            if (!is_string($label) || $label === '') {
                throw new DomainException("Поле [{$key}] має містити непорожній підпис (label).");
            }

            $type = $field['type'] ?? null;

            if (!is_string($type) || is_null(PageFieldType::tryFrom($type))) {
                throw new DomainException("Поле [{$key}] має невідомий тип.");
            }

            $rules = $field['rules'] ?? null;

            if (is_string($rules)) {
                $rules = $rules === '' ? null : $rules;
            } elseif (is_array($rules)) {
                foreach ($rules as $rule) {
                    if (!is_string($rule) || $rule === '') {
                        throw new DomainException("Правила поля [{$key}] можуть бути лише рядками Laravel-валідації.");
                    }
                }
            }

            if (is_null($rules)) {
                throw new DomainException("Поле [{$key}] має містити правила валідації (rules).");
            }

            $cast = $field['cast'] ?? null;

            if (!is_null($cast) && !in_array($cast, self::CASTS, true)) {
                throw new DomainException("Поле [{$key}] має невідомий cast (дозволено: int, bool).");
            }
        }
    }

    /**
     * @param  array<string, array{label: string, type: string, rules: string|list<string>, cast?: string|null}>  $fields
     */
    public static function fromArray(array $fields): static
    {
        return new static($fields);
    }

    /**
     * @param  array<string, array{label: string, type: string, rules: string|list<string>, cast?: string|null}>|null  $fields
     */
    public static function fromOptionalArray(?array $fields): ?static
    {
        return is_null($fields) ? null : new static($fields);
    }

    /**
     * @return list<string>
     */
    public function fieldKeys(): array
    {
        return array_keys($this->fields);
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->fields);
    }

    public function typeOf(string $key): PageFieldType
    {
        return PageFieldType::from($this->fields[$key]['type']);
    }

    /**
     * @return list<string>
     */
    public function rulesOf(string $key): array
    {
        $rules = $this->fields[$key]['rules'];

        return is_string($rules) ? explode('|', $rules) : $rules;
    }

    public function castOf(string $key): ?string
    {
        return $this->fields[$key]['cast'] ?? null;
    }

    /**
     * The multilingual decision: text fields without a cast are stored per
     * locale, everything else as-is.
     */
    public function isTranslatable(string $key): bool
    {
        return $this->typeOf($key)->isText() && is_null($this->castOf($key));
    }

    public function isFile(string $key): bool
    {
        return $this->typeOf($key)->isFile();
    }

    /**
     * @return array<string, array{label: string, type: string, rules: string|list<string>, cast: string|null, translatable: bool}>
     */
    public function toArray(): array
    {
        $normalized = [];

        foreach ($this->fields as $key => $field) {
            $normalized[$key] = [
                'label' => $field['label'],
                'type' => $field['type'],
                'rules' => $field['rules'],
                'cast' => $field['cast'] ?? null,
                'translatable' => $this->isTranslatable($key),
            ];
        }

        return $normalized;
    }

    public function equals(self $other): bool
    {
        return $this->toArray() == $other->toArray();
    }
}
