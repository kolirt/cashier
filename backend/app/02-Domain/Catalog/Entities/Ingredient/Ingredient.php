<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Ingredient;

use App\Domain\Catalog\Entities\Ingredient\Traits\IngredientGuards;
use App\Domain\Catalog\Entities\Ingredient\ValueObjects\IngredientId;
use App\Domain\Catalog\ValueObjects\ExternalCodes;
use App\Domain\Catalog\ValueObjects\FrontpadId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\Entities\Entity;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;

final class Ingredient extends Entity
{
    use IngredientGuards;

    public function __construct(
        protected IngredientId $id,
        protected RegionId $regionId,
        protected ?FrontpadId $frontpadId,
        protected ?ExternalCodes $externalCodes,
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
        ?FrontpadId $frontpadId,
        ?ExternalCodes $externalCodes,
        TranslatableString $name,
        IsActive $isActive,
        SortOrder $sortOrder,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: IngredientId::generate(),
            regionId: $regionId,
            frontpadId: $frontpadId,
            externalCodes: $externalCodes,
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
        return ['name', 'isActive', 'sortOrder', 'frontpadId', 'externalCodes'];
    }
}
