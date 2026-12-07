<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Content\Shared;

use App\Domain\Content\Entities\PageAddition\PageAddition;
use App\Domain\Content\ValueObjects\PageAdditionStructure;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Validation\ValidationException;

/**
 * Builds Laravel validation rules from a block's schema (PageAdditionStructure)
 * and validates+casts the raw `object_data`/`array_data` payload against them
 * (port of the medis schema-driven block validation, extended for the
 * multilingual field convention).
 */
final readonly class PageDataValidator
{
    public function __construct(
        private ValidationFactory $validator,
    ) {}

    /**
     * @param  array{object_data?: array<string, mixed>|null, array_data?: list<array<string, mixed>>|null}  $payload
     * @return array{object_data: array<string, mixed>|null, array_data: list<array<string, mixed>>|null}
     */
    public function validate(PageAddition $addition, array $payload, string $errorPrefix): array
    {
        $objectStructure = $addition->getObjectStructure();
        $arrayStructure = $addition->getArrayStructure();

        $this->assertKnownKeys($objectStructure, $arrayStructure, $payload, $errorPrefix);

        $rules = [
            ...(is_null($objectStructure) ? [] : $this->objectRules($objectStructure)),
            ...(is_null($arrayStructure) ? [] : $this->arrayRules($arrayStructure)),
        ];

        try {
            $validated = $this->validator->make($payload, $rules)->validate();
        } catch (ValidationException $e) {
            throw ValidationException::withMessages($this->prefixErrors($e->errors(), $errorPrefix));
        }

        /** @var array<string, mixed>|null $objectData */
        $objectData = $validated['object_data'] ?? null;
        /** @var list<array<string, mixed>>|null $arrayData */
        $arrayData = $validated['array_data'] ?? null;

        if (!is_null($objectData) && !is_null($objectStructure)) {
            $objectData = $this->castItem($objectStructure, $objectData);
        }

        if (!is_null($arrayData) && !is_null($arrayStructure)) {
            $arrayData = array_values(array_map(
                fn (array $item) => $this->castItem($arrayStructure, $item),
                $arrayData,
            ));
        }

        return [
            'object_data' => $objectData,
            'array_data' => $arrayData,
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    private function objectRules(PageAdditionStructure $structure): array
    {
        $rules = [
            'object_data' => [$this->anyFieldRequired($structure) ? 'required' : 'nullable', 'array'],
        ];

        foreach ($structure->fieldKeys() as $key) {
            $fieldRules = $structure->rulesOf($key);
            $isRequired = in_array('required', $fieldRules, true);

            if ($structure->isTranslatable($key)) {
                $rules["object_data.{$key}"] = [$isRequired ? 'required' : 'nullable', 'array'];
                $rules["object_data.{$key}.*"] = $this->localeRules($fieldRules);
            } elseif ($structure->isFile($key)) {
                $rules["object_data.{$key}"] = [$isRequired ? 'required' : 'nullable', 'uuid'];
            } else {
                $rules["object_data.{$key}"] = $fieldRules;
            }
        }

        return $rules;
    }

    /**
     * @return array<string, list<string>>
     */
    private function arrayRules(PageAdditionStructure $structure): array
    {
        $rules = [
            'array_data' => ['nullable', 'array'],
        ];

        foreach ($structure->fieldKeys() as $key) {
            $fieldRules = $structure->rulesOf($key);
            $isRequired = in_array('required', $fieldRules, true);

            if ($structure->isTranslatable($key)) {
                $rules["array_data.*.{$key}"] = [$isRequired ? 'required' : 'nullable', 'array'];
                $rules["array_data.*.{$key}.*"] = $this->localeRules($fieldRules);
            } elseif ($structure->isFile($key)) {
                $rules["array_data.*.{$key}"] = [$isRequired ? 'required' : 'nullable', 'uuid'];
            } else {
                $rules["array_data.*.{$key}"] = $fieldRules;
            }
        }

        return $rules;
    }

    private function anyFieldRequired(PageAdditionStructure $structure): bool
    {
        foreach ($structure->fieldKeys() as $key) {
            if (in_array('required', $structure->rulesOf($key), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Per-locale value rules: the schema rules minus `required` (a locale may
     * be absent), always prefixed with `nullable` (a locale value may be null).
     *
     * @param  list<string>  $fieldRules
     * @return list<string>
     */
    private function localeRules(array $fieldRules): array
    {
        $withoutRequired = array_values(array_filter(
            $fieldRules,
            fn (string $rule) => $rule !== 'required',
        ));

        return ['nullable', ...$withoutRequired];
    }

    /**
     * The unknown-key guard: every key in the posted data must exist in the
     * addition's schema. Runs before the Laravel rules so an unknown field is
     * always reported (schema rules never validate keys they don't know
     * about — Laravel's `validate()` silently drops unmentioned keys).
     *
     * @param  array{object_data?: array<string, mixed>|null, array_data?: list<array<string, mixed>>|null}  $payload
     */
    private function assertKnownKeys(
        ?PageAdditionStructure $objectStructure,
        ?PageAdditionStructure $arrayStructure,
        array $payload,
        string $errorPrefix,
    ): void {
        $errors = [];

        $objectData = $payload['object_data'] ?? null;

        if (!is_null($objectStructure) && is_array($objectData)) {
            foreach (array_keys($objectData) as $key) {
                if (!$objectStructure->has((string) $key)) {
                    $errors["{$errorPrefix}object_data.{$key}"] = [__('content.unknown_field', ['field' => (string) $key])];
                }
            }
        }

        $arrayData = $payload['array_data'] ?? null;

        if (!is_null($arrayStructure) && is_array($arrayData)) {
            foreach ($arrayData as $index => $item) {
                if (!is_array($item)) {
                    continue;
                }

                foreach (array_keys($item) as $key) {
                    if (!$arrayStructure->has((string) $key)) {
                        $errors["{$errorPrefix}array_data.{$index}.{$key}"] = [__('content.unknown_field', ['field' => (string) $key])];
                    }
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function castItem(PageAdditionStructure $structure, array $item): array
    {
        foreach ($structure->fieldKeys() as $key) {
            if (!array_key_exists($key, $item) || is_null($item[$key])) {
                continue;
            }

            $item[$key] = match ($structure->castOf($key)) {
                'int', 'integer' => (int) $item[$key],
                'bool', 'boolean' => filter_var($item[$key], FILTER_VALIDATE_BOOLEAN),
                default => $item[$key],
            };
        }

        return $item;
    }

    /**
     * @param  array<string, list<string>>  $errors
     * @return array<string, list<string>>
     */
    private function prefixErrors(array $errors, string $prefix): array
    {
        $prefixed = [];

        foreach ($errors as $key => $messages) {
            $prefixed[$prefix.$key] = $messages;
        }

        return $prefixed;
    }
}
