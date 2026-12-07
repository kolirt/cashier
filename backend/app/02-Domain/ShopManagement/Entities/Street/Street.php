<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Street;

use App\Domain\ShopManagement\Entities\City\ValueObjects\CityId;
use App\Domain\ShopManagement\Entities\Street\Traits\StreetGuards;
use App\Domain\ShopManagement\Entities\Street\ValueObjects\StreetId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\Entities\Entity;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;

final class Street extends Entity
{
    use StreetGuards;

    public function __construct(
        protected StreetId $id,
        protected CityId $cityId,
        protected TranslatableString $name,
        protected IsActive $isActive,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function create(
        CityId $cityId,
        TranslatableString $name,
        IsActive $isActive,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: StreetId::generate(),
            cityId: $cityId,
            name: $name,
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
        return ['name', 'isActive'];
    }
}
