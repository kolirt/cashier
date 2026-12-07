<?php

declare(strict_types=1);

namespace App\Shared;

abstract readonly class Collectionable
{
    abstract public static function fromArray(array $items): static;

    abstract public static function fromOptionalArray(?array $items): ?static;

    public function count(): int
    {
        return count($this->items);
    }

    abstract public function toArray(): array;
}
