<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Street\Contexts;

use App\Domain\ShopManagement\Entities\City\ValueObjects\CityId;
use App\Domain\ShopManagement\Entities\Street\Events\StreetWasCreated;
use App\Domain\ShopManagement\Entities\Street\Events\StreetWasDeleted;
use App\Domain\ShopManagement\Entities\Street\Events\StreetWasUpdated;
use App\Domain\ShopManagement\Entities\Street\Street;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\ValueObjects\TranslatableString;

final readonly class StreetCrmContext
{
    public function __construct(
        private Street $street,
    ) {}

    public static function create(
        CityId $cityId,
        TranslatableString $name,
        IsActive $isActive,
    ): self {
        $street = Street::create(
            cityId: $cityId,
            name: $name,
            isActive: $isActive,
        );

        $street->recordEvent(new StreetWasCreated($street));

        return new self($street);
    }

    public function rename(TranslatableString $name): self
    {
        $this->street->changeName($name);
        $this->street->guard();

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->street->changeIsActive($isActive);

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->street->recordEvent(new StreetWasUpdated($this->street));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->street->recordEvent(new StreetWasDeleted($this->street->getId()));

        return $this;
    }

    public function getStreet(): Street
    {
        return $this->street;
    }
}
