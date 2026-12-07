<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Zone;

use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Domain\ShopManagement\Entities\Zone\Traits\ZoneGuards;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\Cents;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneColor;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneId;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneName;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZonePaths;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

final class Zone extends Entity
{
    use ZoneGuards;

    public function __construct(
        protected ZoneId $id,
        protected KitchenId $kitchenId,
        protected ZoneName $name,
        protected ?ZoneColor $color,
        protected ZonePaths $paths,
        protected Cents $deliveryPrice,
        protected Cents $minOrderAmount,
        protected ?Cents $freeDeliveryFrom,
        protected IsActive $isActive,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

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
        $date = new DateTimeImmutable;

        $entity = new self(
            id: ZoneId::generate(),
            kitchenId: $kitchenId,
            name: $name,
            color: $color,
            paths: $paths,
            deliveryPrice: $deliveryPrice,
            minOrderAmount: $minOrderAmount,
            freeDeliveryFrom: $freeDeliveryFrom,
            isActive: $isActive,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->guard();
        $entity->markAsCreated();

        return $entity;
    }

    protected function changeable(): array
    {
        return ['name', 'color', 'paths', 'deliveryPrice', 'minOrderAmount', 'freeDeliveryFrom', 'isActive'];
    }
}
