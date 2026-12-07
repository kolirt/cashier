<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Entities\Order\ValueObjects;

use DomainException;

/**
 * The delivery GPS point of an order. Either both coordinates are present or
 * neither (a pickup order carries no point).
 */
final readonly class OrderGeo
{
    public function __construct(
        public ?float $lat = null,
        public ?float $lng = null,
    ) {
        if (is_null($lat) !== is_null($lng)) {
            throw new DomainException('Координати замовлення повинні бути задані парою lat/lng.');
        }

        if (!is_null($lat) && ($lat < -90 || $lat > 90)) {
            throw new DomainException('Широта замовлення має бути в межах від -90 до 90.');
        }

        if (!is_null($lng) && ($lng < -180 || $lng > 180)) {
            throw new DomainException('Довгота замовлення має бути в межах від -180 до 180.');
        }
    }

    public function isPresent(): bool
    {
        return !is_null($this->lat) && !is_null($this->lng);
    }
}
