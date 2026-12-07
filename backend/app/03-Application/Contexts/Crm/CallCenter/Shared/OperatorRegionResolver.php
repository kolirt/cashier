<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\CallCenter\Shared;

use App\Application\Interfaces\Repositories\Kitchen\Criteria\KitchenIsActiveCriteria;
use App\Application\Interfaces\Repositories\Kitchen\Criteria\KitchenRegionCriteria;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionIsActiveCriteria;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionShopCriteria;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Domain\ShopManagement\Entities\Kitchen\Kitchen;
use App\Domain\ShopManagement\Entities\Region\Region;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use DomainException;
use Illuminate\Validation\ValidationException;

/**
 * Resolves the region an operator order/preview is priced in. Unlike the
 * storefront (which locates the region by GPS zone) the operator states the
 * region directly, or we fall back to the shop's first active region. Also
 * exposes the region's first active kitchen so the order carries a Frontpad
 * affiliate.
 */
final readonly class OperatorRegionResolver
{
    public function __construct(
        private RegionRepositoryInterface $regions,
        private KitchenRepositoryInterface $kitchens,
    ) {}

    public function resolve(ShopId $shopId, ?string $regionId): Region
    {
        if (!is_null($regionId)) {
            $region = $this->regions->find(RegionId::fromString($regionId));

            if (is_null($region) || $region->getShopId()->notEquals($shopId) || !$region->getIsActive()->getValue()) {
                throw ValidationException::withMessages(['region_id' => __('orders.region_invalid')]);
            }

            return $region;
        }

        $regions = $this->regions
            ->withCriteria(new RegionShopCriteria($shopId->getValueAsString()))
            ->withCriteria(new RegionIsActiveCriteria(true))
            ->get();

        if ($regions === []) {
            throw new DomainException(__('orders.region_invalid'));
        }

        return $regions[0];
    }

    public function firstKitchen(Region $region): ?Kitchen
    {
        $kitchens = $this->kitchens
            ->withCriteria(new KitchenRegionCriteria($region->getId()->getValueAsString()))
            ->withCriteria(new KitchenIsActiveCriteria(true))
            ->get();

        return $kitchens[0] ?? null;
    }
}
