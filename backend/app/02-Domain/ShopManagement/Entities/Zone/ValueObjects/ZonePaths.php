<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Zone\ValueObjects;

use DomainException;

/**
 * The GPS polygons of a delivery zone: a list of polygons, each a list of
 * `{lat, lng}` points. Stored as the single source of truth in the `paths`
 * JSON column — polygons are never hardcoded anywhere else.
 */
final readonly class ZonePaths
{
    /**
     * @param  list<list<array{lat: float, lng: float}>>  $polygons
     */
    public function __construct(private array $polygons)
    {
        foreach ($polygons as $polygon) {
            if (!is_array($polygon) || count($polygon) < 3) {
                throw new DomainException('Полігон зони повинен містити щонайменше три точки.');
            }

            foreach ($polygon as $point) {
                if (!is_array($point) || !isset($point['lat'], $point['lng'])) {
                    throw new DomainException('Точка полігона повинна містити координати lat і lng.');
                }

                if (!is_numeric($point['lat']) || !is_numeric($point['lng'])) {
                    throw new DomainException('Координати точки полігона повинні бути числами.');
                }

                if ($point['lat'] < -90 || $point['lat'] > 90) {
                    throw new DomainException('Широта точки полігона повинна бути в межах від -90 до 90.');
                }

                if ($point['lng'] < -180 || $point['lng'] > 180) {
                    throw new DomainException('Довгота точки полігона повинна бути в межах від -180 до 180.');
                }
            }
        }
    }

    /**
     * @param  list<list<array{lat: float, lng: float}>>  $polygons
     */
    public static function fromArray(array $polygons): self
    {
        $normalized = [];

        foreach (array_values($polygons) as $polygon) {
            if (!is_array($polygon)) {
                throw new DomainException('Полігон зони повинен бути масивом точок.');
            }

            $points = [];

            foreach (array_values($polygon) as $point) {
                if (!is_array($point) || !isset($point['lat'], $point['lng']) || !is_numeric($point['lat']) || !is_numeric($point['lng'])) {
                    throw new DomainException('Точка полігона повинна містити числові координати lat і lng.');
                }

                $points[] = [
                    'lat' => (float) $point['lat'],
                    'lng' => (float) $point['lng'],
                ];
            }

            $normalized[] = $points;
        }

        return new self($normalized);
    }

    public function isEmpty(): bool
    {
        return $this->polygons === [];
    }

    /**
     * @return list<list<array{lat: float, lng: float}>>
     */
    public function toArray(): array
    {
        return $this->polygons;
    }

    public function equals(self $other): bool
    {
        return $this->polygons === $other->polygons;
    }
}
