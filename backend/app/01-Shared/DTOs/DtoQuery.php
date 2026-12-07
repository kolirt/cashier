<?php

declare(strict_types=1);

namespace App\Shared\DTOs;

use BackedEnum;

abstract readonly class DtoQuery
{
    /**
     * @param  array<string, mixed>  $data
     */
    abstract public static function fromArray(array $data): static;

    /** @param array<string, mixed> $data */
    protected static function parsePage(array $data): int
    {
        return max((int) ($data['page'] ?? 1), 1);
    }

    /** @param array<string, mixed> $data */
    protected static function parsePerPage(array $data, int $default = 15, int $max = 100): int
    {
        return min(max((int) ($data['perPage'] ?? $default), 1), $max);
    }

    /** @param array<string, mixed> $data */
    protected static function parseOptionalBool(array $data, string $key): ?bool
    {
        return array_key_exists($key, $data)
            ? filter_var($data[$key], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
            : null;
    }

    /**
     * @template T of \BackedEnum
     *
     * @param  array<string, mixed>  $data
     * @param  class-string<T>  $enumClass
     * @return T
     */
    protected static function parseEnum(array $data, string $key, string $enumClass): BackedEnum
    {
        return $enumClass::from($data[$key]);
    }

    /**
     * @template T of \BackedEnum
     *
     * @param  array<string, mixed>  $data
     * @param  class-string<T>  $enumClass
     * @return T|null
     */
    protected static function parseOptionalEnum(array $data, string $key, string $enumClass): ?BackedEnum
    {
        $value = $data[$key] ?? null;

        return is_null($value) ? null : $enumClass::from($value);
    }
}
