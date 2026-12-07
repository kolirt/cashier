<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Services;

use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZonePaths;
use App\Domain\ShopManagement\Entities\Zone\Zone;
use App\Domain\ShopManagement\Services\Results\DeliveryQuote;

/**
 * Geo delivery resolution. Pure domain logic: given the candidate zones (the
 * Application layer loads the active zones of a region) and a GPS point, the
 * first zone whose polygons contain the point wins. Delivery pricing is a
 * function of the zone and the cart subtotal.
 *
 * Point-in-polygon uses a hand-rolled ray-casting test (no geo package added):
 * longitude is the x axis, latitude the y axis.
 */
final class DeliveryZoneResolver
{
    /**
     * @param  iterable<Zone>  $zones
     */
    public function locate(iterable $zones, float $lat, float $lng): ?Zone
    {
        foreach ($zones as $zone) {
            if (self::containsPoint($zone->getPaths(), $lat, $lng)) {
                return $zone;
            }
        }

        return null;
    }

    public function quote(Zone $zone, int $subtotal): DeliveryQuote
    {
        $minOrderAmount = $zone->getMinOrderAmount()->getValue();
        $freeDeliveryFrom = $zone->getFreeDeliveryFrom()?->getValue();

        $freeApplied = !is_null($freeDeliveryFrom) && $subtotal >= $freeDeliveryFrom;

        return new DeliveryQuote(
            price: $freeApplied ? 0 : $zone->getDeliveryPrice()->getValue(),
            freeApplied: $freeApplied,
            belowMin: $subtotal < $minOrderAmount,
        );
    }

    /**
     * Ray-casting point-in-polygon across every polygon of the zone. A point
     * on any polygon returns true.
     */
    public static function containsPoint(ZonePaths $paths, float $lat, float $lng): bool
    {
        foreach ($paths->toArray() as $polygon) {
            if (self::inPolygon($polygon, $lat, $lng)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<array{lat: float, lng: float}>  $polygon
     */
    private static function inPolygon(array $polygon, float $lat, float $lng): bool
    {
        $inside = false;
        $count = count($polygon);

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            $xi = $polygon[$i]['lng'];
            $yi = $polygon[$i]['lat'];
            $xj = $polygon[$j]['lng'];
            $yj = $polygon[$j]['lat'];

            $intersects = (($yi > $lat) !== ($yj > $lat))
                && ($lng < ($xj - $xi) * ($lat - $yi) / (($yj - $yi) ?: 1e-12) + $xi);

            if ($intersects) {
                $inside = !$inside;
            }
        }

        return $inside;
    }
}
