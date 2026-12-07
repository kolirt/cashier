<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Kitchen\ValueObjects;

use DomainException;

final readonly class Coordinates
{
    public function __construct(
        private float $lat,
        private float $lon,
    ) {
        if ($lat < -90 || $lat > 90) {
            throw new DomainException('Широта повинна бути в межах від -90 до 90.');
        }

        if ($lon < -180 || $lon > 180) {
            throw new DomainException('Довгота повинна бути в межах від -180 до 180.');
        }
    }

    public static function fromFloats(float $lat, float $lon): self
    {
        return new self($lat, $lon);
    }

    public function getLat(): float
    {
        return $this->lat;
    }

    public function getLon(): float
    {
        return $this->lon;
    }

    /**
     * @return array{lat: float, lon: float}
     */
    public function toArray(): array
    {
        return [
            'lat' => $this->lat,
            'lon' => $this->lon,
        ];
    }
}
