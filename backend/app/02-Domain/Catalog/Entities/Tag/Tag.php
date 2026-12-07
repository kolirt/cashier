<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Tag;

use App\Domain\Catalog\Entities\Tag\Traits\TagGuards;
use App\Domain\Catalog\Entities\Tag\ValueObjects\TagId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\Entities\Entity;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;

final class Tag extends Entity
{
    use TagGuards;

    public function __construct(
        protected TagId $id,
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
            id: TagId::generate(),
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
