<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Zone\Contexts;

use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Domain\ShopManagement\Entities\Zone\Events\ZoneWasCreated;
use App\Domain\ShopManagement\Entities\Zone\Events\ZoneWasDeleted;
use App\Domain\ShopManagement\Entities\Zone\Events\ZoneWasUpdated;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\Cents;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneColor;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneName;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZonePaths;
use App\Domain\ShopManagement\Entities\Zone\Zone;
use App\Domain\ShopManagement\ValueObjects\IsActive;

final readonly class ZoneCrmContext
{
    public function __construct(
        private Zone $zone,
    ) {}

    public static function create(
        KitchenId $kitchenId,
        ZoneName $name,
        ?ZoneColor $color,
        ZonePaths $paths,
        Cents $deliveryPrice,
        Cents $minOrderAmount,
        ?Cents $freeDeliveryFrom,
        IsActive $isActive,
    ): self {
        $zone = Zone::create(
            kitchenId: $kitchenId,
            name: $name,
            color: $color,
            paths: $paths,
            deliveryPrice: $deliveryPrice,
            minOrderAmount: $minOrderAmount,
            freeDeliveryFrom: $freeDeliveryFrom,
            isActive: $isActive,
        );

        $zone->recordEvent(new ZoneWasCreated($zone));

        return new self($zone);
    }

    public function rename(ZoneName $name): self
    {
        $this->zone->changeName($name);
        $this->zone->guard();

        return $this;
    }

    public function recolor(?ZoneColor $color): self
    {
        $this->zone->changeColor($color);

        return $this;
    }

    public function redraw(ZonePaths $paths): self
    {
        $this->zone->changePaths($paths);

        return $this;
    }

    public function reprice(Cents $deliveryPrice, Cents $minOrderAmount, ?Cents $freeDeliveryFrom): self
    {
        $this->zone->changeDeliveryPrice($deliveryPrice);
        $this->zone->changeMinOrderAmount($minOrderAmount);
        $this->zone->changeFreeDeliveryFrom($freeDeliveryFrom);
        $this->zone->guard();

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->zone->changeIsActive($isActive);

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->zone->recordEvent(new ZoneWasUpdated($this->zone));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->zone->recordEvent(new ZoneWasDeleted($this->zone->getId()));

        return $this;
    }

    public function getZone(): Zone
    {
        return $this->zone;
    }
}
