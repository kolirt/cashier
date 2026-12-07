<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Kitchen;

use App\Domain\ShopManagement\Entities\Kitchen\Traits\KitchenGuards;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\Address;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\Coordinates;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\FrontpadId;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\GlovoStoreId;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenName;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

final class Kitchen extends Entity
{
    use KitchenGuards;

    public function __construct(
        protected KitchenId $id,
        protected RegionId $regionId,
        protected KitchenName $name,
        protected ?FrontpadId $frontpadAffiliate,
        protected ?FrontpadId $frontpadPoint,
        protected ?GlovoStoreId $glovoStoreId,
        protected ?Address $address,
        protected ?Coordinates $coordinates,
        protected IsActive $isActive,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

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
        $date = new DateTimeImmutable;

        $entity = new self(
            id: KitchenId::generate(),
            regionId: $regionId,
            name: $name,
            frontpadAffiliate: $frontpadAffiliate,
            frontpadPoint: $frontpadPoint,
            glovoStoreId: $glovoStoreId,
            address: $address,
            coordinates: $coordinates,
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
        return ['name', 'frontpadAffiliate', 'frontpadPoint', 'glovoStoreId', 'address', 'coordinates', 'isActive'];
    }
}
