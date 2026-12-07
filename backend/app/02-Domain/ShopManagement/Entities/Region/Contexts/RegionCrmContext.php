<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Region\Contexts;

use App\Domain\ShopManagement\Entities\Region\Events\RegionWasCreated;
use App\Domain\ShopManagement\Entities\Region\Events\RegionWasDeleted;
use App\Domain\ShopManagement\Entities\Region\Events\RegionWasUpdated;
use App\Domain\ShopManagement\Entities\Region\Region;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\ValueObjects\TranslatableString;

final readonly class RegionCrmContext
{
    public function __construct(
        private Region $region,
    ) {}

    public static function create(
        ShopId $shopId,
        TranslatableString $name,
        IsActive $isActive,
        SortOrder $sortOrder,
    ): self {
        $region = Region::create(
            shopId: $shopId,
            name: $name,
            isActive: $isActive,
            sortOrder: $sortOrder,
        );

        $region->recordEvent(new RegionWasCreated($region));

        return new self($region);
    }

    public function rename(TranslatableString $name): self
    {
        $this->region->changeName($name);
        $this->region->guard();

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->region->changeIsActive($isActive);

        return $this;
    }

    public function reorder(SortOrder $sortOrder): self
    {
        $this->region->changeSortOrder($sortOrder);

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->region->recordEvent(new RegionWasUpdated($this->region));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->region->recordEvent(new RegionWasDeleted($this->region->getId()));

        return $this;
    }

    public function getRegion(): Region
    {
        return $this->region;
    }
}
