<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\City\Contexts;

use App\Domain\ShopManagement\Entities\City\City;
use App\Domain\ShopManagement\Entities\City\Events\CityWasCreated;
use App\Domain\ShopManagement\Entities\City\Events\CityWasDeleted;
use App\Domain\ShopManagement\Entities\City\Events\CityWasUpdated;
use App\Domain\ShopManagement\Entities\City\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\ValueObjects\TranslatableString;

final readonly class CityCrmContext
{
    public function __construct(
        private City $city,
    ) {}

    public static function create(
        RegionId $regionId,
        TranslatableString $name,
        IsActive $isActive,
        SortOrder $sortOrder,
    ): self {
        $city = City::create(
            regionId: $regionId,
            name: $name,
            isActive: $isActive,
            sortOrder: $sortOrder,
        );

        $city->recordEvent(new CityWasCreated($city));

        return new self($city);
    }

    public function rename(TranslatableString $name): self
    {
        $this->city->changeName($name);
        $this->city->guard();

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->city->changeIsActive($isActive);

        return $this;
    }

    public function reorder(SortOrder $sortOrder): self
    {
        $this->city->changeSortOrder($sortOrder);

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->city->recordEvent(new CityWasUpdated($this->city));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->city->recordEvent(new CityWasDeleted($this->city->getId()));

        return $this;
    }

    public function getCity(): City
    {
        return $this->city;
    }
}
