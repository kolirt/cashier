<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Entities\Order\ValueObjects;

/**
 * The postal delivery address snapshot of an order. Every field is optional
 * (pickup orders carry none); `cityId` references a City by its ULID string.
 */
final readonly class OrderAddress
{
    public function __construct(
        public ?string $cityId = null,
        public ?string $street = null,
        public ?string $house = null,
        public ?string $flat = null,
        public ?string $porch = null,
        public ?string $code = null,
        public ?string $floor = null,
        public ?string $comment = null,
    ) {}
}
