<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Storefront\CalcDelivery;

use App\Application\Interfaces\Repositories\Kitchen\Criteria\KitchenIsActiveCriteria;
use App\Application\Interfaces\Repositories\Kitchen\Criteria\KitchenRegionCriteria;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionIsActiveCriteria;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionShopCriteria;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneIsActiveCriteria;
use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneKitchenCriteria;
use App\Application\Interfaces\Repositories\Zone\ZoneRepositoryInterface;
use App\Domain\ShopManagement\Services\DeliveryZoneResolver;

/**
 * Public delivery calculator: resolves the delivery zone (and its kitchen /
 * region) for a GPS point and prices delivery for the given cart subtotal.
 */
final readonly class CalcDeliveryUseCase
{
    public function __construct(
        private RegionRepositoryInterface $regions,
        private KitchenRepositoryInterface $kitchens,
        private ZoneRepositoryInterface $zones,
        private DeliveryZoneResolver $resolver,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(string $shopId, float $lat, float $lng, int $subtotal = 0): array
    {
        $kitchenByZone = [];
        $regionByKitchen = [];
        $allZones = [];

        $regions = $this->regions
            ->withCriteria(new RegionShopCriteria($shopId))
            ->withCriteria(new RegionIsActiveCriteria(true))
            ->get();

        foreach ($regions as $region) {
            $kitchens = $this->kitchens
                ->withCriteria(new KitchenRegionCriteria($region->getId()->getValueAsString()))
                ->withCriteria(new KitchenIsActiveCriteria(true))
                ->get();

            foreach ($kitchens as $kitchen) {
                $regionByKitchen[$kitchen->getId()->getValueAsString()] = $region->getId()->getValueAsString();

                foreach (
                    $this->zones
                        ->withCriteria(new ZoneKitchenCriteria($kitchen->getId()->getValueAsString()))
                        ->withCriteria(new ZoneIsActiveCriteria(true))
                        ->get() as $zone
                ) {
                    $allZones[] = $zone;
                    $kitchenByZone[$zone->getId()->getValueAsString()] = $kitchen->getId()->getValueAsString();
                }
            }
        }

        $zone = $this->resolver->locate($allZones, $lat, $lng);

        if (is_null($zone)) {
            return ['available' => false];
        }

        $quote = $this->resolver->quote($zone, $subtotal);
        $kitchenId = $kitchenByZone[$zone->getId()->getValueAsString()];

        return [
            'available' => true,
            'zone_id' => $zone->getId()->getValueAsString(),
            'kitchen_id' => $kitchenId,
            'region_id' => $regionByKitchen[$kitchenId],
            'delivery_price' => $quote->price,
            'free_applied' => $quote->freeApplied,
            'below_min' => $quote->belowMin,
            'min_order_amount' => $zone->getMinOrderAmount()->getValue(),
            'free_delivery_from' => $zone->getFreeDeliveryFrom()?->getValue(),
        ];
    }
}
