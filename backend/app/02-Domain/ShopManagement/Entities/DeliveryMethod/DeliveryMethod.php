<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\DeliveryMethod;

use App\Domain\ShopManagement\Entities\DeliveryMethod\Enums\DeliveryMethodType;
use App\Domain\ShopManagement\Entities\DeliveryMethod\Traits\DeliveryMethodGuards;
use App\Domain\ShopManagement\Entities\DeliveryMethod\ValueObjects\DeliveryMethodId;
use App\Domain\ShopManagement\Entities\DeliveryMethod\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\Entities\Entity;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;

final class DeliveryMethod extends Entity
{
    use DeliveryMethodGuards;

    public function __construct(
        protected DeliveryMethodId $id,
        protected RegionId $regionId,
        protected TranslatableString $name,
        protected DeliveryMethodType $type,
        protected IsActive $isActive,
        protected SortOrder $sortOrder,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function create(
        RegionId $regionId,
        TranslatableString $name,
        DeliveryMethodType $type,
        IsActive $isActive,
        SortOrder $sortOrder,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: DeliveryMethodId::generate(),
            regionId: $regionId,
            name: $name,
            type: $type,
            isActive: $isActive,
            sortOrder: $sortOrder,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->guard();
        $entity->markAsCreated();

        return $entity;
    }

    protected function changeable(): array
    {
        return ['name', 'type', 'isActive', 'sortOrder'];
    }
}
