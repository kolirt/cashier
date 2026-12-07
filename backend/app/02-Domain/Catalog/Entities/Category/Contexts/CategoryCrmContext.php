<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Category\Contexts;

use App\Domain\Catalog\Entities\Category\Category;
use App\Domain\Catalog\Entities\Category\Events\CategoryWasCreated;
use App\Domain\Catalog\Entities\Category\Events\CategoryWasDeleted;
use App\Domain\Catalog\Entities\Category\Events\CategoryWasUpdated;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\ValueObjects\TranslatableString;

final readonly class CategoryCrmContext
{
    public function __construct(
        private Category $category,
    ) {}

    public static function create(
        RegionId $regionId,
        TranslatableString $name,
        IsActive $isActive,
        SortOrder $sortOrder,
    ): self {
        $category = Category::create(
            regionId: $regionId,
            name: $name,
            isActive: $isActive,
            sortOrder: $sortOrder,
        );

        $category->recordEvent(new CategoryWasCreated($category));

        return new self($category);
    }

    public function rename(TranslatableString $name): self
    {
        $this->category->changeName($name);
        $this->category->guard();

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->category->changeIsActive($isActive);

        return $this;
    }

    public function reorder(SortOrder $sortOrder): self
    {
        $this->category->changeSortOrder($sortOrder);

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->category->recordEvent(new CategoryWasUpdated($this->category));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->category->recordEvent(new CategoryWasDeleted($this->category->getId()));

        return $this;
    }

    public function getCategory(): Category
    {
        return $this->category;
    }
}
