<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Ingredient\Contexts;

use App\Domain\Catalog\Entities\Ingredient\Events\IngredientWasCreated;
use App\Domain\Catalog\Entities\Ingredient\Events\IngredientWasDeleted;
use App\Domain\Catalog\Entities\Ingredient\Events\IngredientWasUpdated;
use App\Domain\Catalog\Entities\Ingredient\Ingredient;
use App\Domain\Catalog\ValueObjects\ExternalCodes;
use App\Domain\Catalog\ValueObjects\FrontpadId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\ValueObjects\TranslatableString;

final readonly class IngredientCrmContext
{
    public function __construct(
        private Ingredient $ingredient,
    ) {}

    public static function create(
        RegionId $regionId,
        ?FrontpadId $frontpadId,
        ?ExternalCodes $externalCodes,
        TranslatableString $name,
        IsActive $isActive,
        SortOrder $sortOrder,
    ): self {
        $ingredient = Ingredient::create(
            regionId: $regionId,
            frontpadId: $frontpadId,
            externalCodes: $externalCodes,
            name: $name,
            isActive: $isActive,
            sortOrder: $sortOrder,
        );

        $ingredient->recordEvent(new IngredientWasCreated($ingredient));

        return new self($ingredient);
    }

    public function rename(TranslatableString $name): self
    {
        $this->ingredient->changeName($name);
        $this->ingredient->guard();

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->ingredient->changeIsActive($isActive);

        return $this;
    }

    public function reorder(SortOrder $sortOrder): self
    {
        $this->ingredient->changeSortOrder($sortOrder);

        return $this;
    }

    public function setFrontpadId(?FrontpadId $frontpadId): self
    {
        $this->ingredient->changeFrontpadId($frontpadId);

        return $this;
    }

    public function setExternalCodes(?ExternalCodes $externalCodes): self
    {
        $this->ingredient->changeExternalCodes($externalCodes);

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->ingredient->recordEvent(new IngredientWasUpdated($this->ingredient));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->ingredient->recordEvent(new IngredientWasDeleted($this->ingredient->getId()));

        return $this;
    }

    public function getIngredient(): Ingredient
    {
        return $this->ingredient;
    }
}
