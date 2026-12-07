<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\DeliveryMethod\Contexts;

use App\Domain\ShopManagement\Entities\DeliveryMethod\DeliveryMethod;
use App\Domain\ShopManagement\Entities\DeliveryMethod\Enums\DeliveryMethodType;
use App\Domain\ShopManagement\Entities\DeliveryMethod\Events\DeliveryMethodWasCreated;
use App\Domain\ShopManagement\Entities\DeliveryMethod\Events\DeliveryMethodWasDeleted;
use App\Domain\ShopManagement\Entities\DeliveryMethod\Events\DeliveryMethodWasUpdated;
use App\Domain\ShopManagement\Entities\DeliveryMethod\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\ValueObjects\TranslatableString;

final readonly class DeliveryMethodCrmContext
{
    public function __construct(
        private DeliveryMethod $deliveryMethod,
    ) {}

    public static function create(
        RegionId $regionId,
        TranslatableString $name,
        DeliveryMethodType $type,
        IsActive $isActive,
        SortOrder $sortOrder,
    ): self {
        $deliveryMethod = DeliveryMethod::create(
            regionId: $regionId,
            name: $name,
            type: $type,
            isActive: $isActive,
            sortOrder: $sortOrder,
        );

        $deliveryMethod->recordEvent(new DeliveryMethodWasCreated($deliveryMethod));

        return new self($deliveryMethod);
    }

    public function rename(TranslatableString $name): self
    {
        $this->deliveryMethod->changeName($name);
        $this->deliveryMethod->guard();

        return $this;
    }

    public function retype(DeliveryMethodType $type): self
    {
        $this->deliveryMethod->changeType($type);

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->deliveryMethod->changeIsActive($isActive);

        return $this;
    }

    public function reorder(SortOrder $sortOrder): self
    {
        $this->deliveryMethod->changeSortOrder($sortOrder);

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->deliveryMethod->recordEvent(new DeliveryMethodWasUpdated($this->deliveryMethod));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->deliveryMethod->recordEvent(new DeliveryMethodWasDeleted($this->deliveryMethod->getId()));

        return $this;
    }

    public function getDeliveryMethod(): DeliveryMethod
    {
        return $this->deliveryMethod;
    }
}
