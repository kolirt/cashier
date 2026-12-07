<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Kitchen\Contexts;

use App\Domain\ShopManagement\Entities\Kitchen\Events\KitchenWasCreated;
use App\Domain\ShopManagement\Entities\Kitchen\Events\KitchenWasDeleted;
use App\Domain\ShopManagement\Entities\Kitchen\Events\KitchenWasUpdated;
use App\Domain\ShopManagement\Entities\Kitchen\Kitchen;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\Address;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\Coordinates;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\FrontpadId;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\GlovoStoreId;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenName;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;

final readonly class KitchenCrmContext
{
    public function __construct(
        private Kitchen $kitchen,
    ) {}

    public static function create(
        RegionId $regionId,
        KitchenName $name,
        ?FrontpadId $frontpadAffiliate,
        ?FrontpadId $frontpadPoint,
        ?GlovoStoreId $glovoStoreId,
        ?Address $address,
        ?Coordinates $coordinates,
        IsActive $isActive,
    ): self {
        $kitchen = Kitchen::create(
            regionId: $regionId,
            name: $name,
            frontpadAffiliate: $frontpadAffiliate,
            frontpadPoint: $frontpadPoint,
            glovoStoreId: $glovoStoreId,
            address: $address,
            coordinates: $coordinates,
            isActive: $isActive,
        );

        $kitchen->recordEvent(new KitchenWasCreated($kitchen));

        return new self($kitchen);
    }

    public function rename(KitchenName $name): self
    {
        $this->kitchen->changeName($name);
        $this->kitchen->guard();

        return $this;
    }

    public function setFrontpad(?FrontpadId $affiliate, ?FrontpadId $point): self
    {
        $this->kitchen->changeFrontpadAffiliate($affiliate);
        $this->kitchen->changeFrontpadPoint($point);

        return $this;
    }

    public function setGlovoStore(?GlovoStoreId $glovoStoreId): self
    {
        $this->kitchen->changeGlovoStoreId($glovoStoreId);

        return $this;
    }

    public function setAddress(?Address $address): self
    {
        $this->kitchen->changeAddress($address);

        return $this;
    }

    public function setCoordinates(?Coordinates $coordinates): self
    {
        $this->kitchen->changeCoordinates($coordinates);

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->kitchen->changeIsActive($isActive);

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->kitchen->recordEvent(new KitchenWasUpdated($this->kitchen));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->kitchen->recordEvent(new KitchenWasDeleted($this->kitchen->getId()));

        return $this;
    }

    public function getKitchen(): Kitchen
    {
        return $this->kitchen;
    }
}
