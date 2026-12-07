<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\City;

use App\Domain\ShopManagement\Entities\City\Traits\CityGuards;
use App\Domain\ShopManagement\Entities\City\ValueObjects\CityId;
use App\Domain\ShopManagement\Entities\City\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\Entities\Entity;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;

final class City extends Entity
{
    use CityGuards;

    public function __construct(
        protected CityId $id,
        protected RegionId $regionId,
        protected TranslatableString $name,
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
        IsActive $isActive,
        SortOrder $sortOrder,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: CityId::generate(),
            regionId: $regionId,
            name: $name,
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
        return ['name', 'isActive', 'sortOrder'];
    }
}
