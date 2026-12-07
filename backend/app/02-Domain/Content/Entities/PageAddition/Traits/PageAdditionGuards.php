<?php

declare(strict_types=1);

namespace App\Domain\Content\Entities\PageAddition\Traits;

use App\Domain\Content\ValueObjects\PageAdditionStructure;
use DomainException;

trait PageAdditionGuards
{
    /**
     * A block must define at least one schema (object and/or array), and the
     * stored data must conform to its schema shape.
     */
    public function guard(): void
    {
        if (is_null($this->objectStructure) && is_null($this->arrayStructure)) {
            throw new DomainException('Блок сторінки повинен містити хоча б одну схему (object або array).');
        }

        if (!is_null($this->objectData)) {
            if (is_null($this->objectStructure)) {
                throw new DomainException('Блок не може містити object-дані без object-схеми.');
            }

            $this->guardDataShape($this->objectStructure, $this->objectData);
        }

        if (!is_null($this->arrayData)) {
            if (is_null($this->arrayStructure)) {
                throw new DomainException('Блок не може містити array-дані без array-схеми.');
            }

            foreach ($this->arrayData as $item) {
                if (!is_array($item)) {
                    throw new DomainException('Кожен елемент array-даних блока має бути об’єктом полів.');
                }

                $this->guardDataShape($this->arrayStructure, $item);
            }
        }
    }

    /**
     * Shape conformance: no unknown keys; translatable fields hold a
     * `{locale: string}` map; file fields hold a UUID string or null.
     * Value-level constraints (required, max, ...) are enforced by the
     * schema-driven Laravel validation in the application layer.
     *
     * @param  array<string, mixed>  $data
     */
    private function guardDataShape(PageAdditionStructure $structure, array $data): void
    {
        foreach ($data as $key => $value) {
            if (!$structure->has((string) $key)) {
                throw new DomainException("Дані блока містять невідоме поле [{$key}].");
            }

            if ($structure->isTranslatable((string) $key) && !is_null($value)) {
                if (!is_array($value)) {
                    throw new DomainException("Мультимовне поле [{$key}] має бути об’єктом {локаль: значення}.");
                }

                foreach ($value as $locale => $translation) {
                    if (!is_string($locale) || $locale === '' || (!is_string($translation) && !is_null($translation))) {
                        throw new DomainException("Мультимовне поле [{$key}] має бути об’єктом {локаль: значення}.");
                    }
                }
            }

            if ($structure->isFile((string) $key) && !is_null($value) && !is_string($value)) {
                throw new DomainException("Файлове поле [{$key}] має містити UUID файлу або null.");
            }
        }
    }
}
