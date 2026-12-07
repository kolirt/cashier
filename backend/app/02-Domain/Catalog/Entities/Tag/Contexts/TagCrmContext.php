<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Tag\Contexts;

use App\Domain\Catalog\Entities\Tag\Events\TagWasCreated;
use App\Domain\Catalog\Entities\Tag\Events\TagWasDeleted;
use App\Domain\Catalog\Entities\Tag\Events\TagWasUpdated;
use App\Domain\Catalog\Entities\Tag\Tag;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\ValueObjects\TranslatableString;

final readonly class TagCrmContext
{
    public function __construct(
        private Tag $tag,
    ) {}

    public static function create(
        RegionId $regionId,
        TranslatableString $name,
        IsActive $isActive,
        SortOrder $sortOrder,
    ): self {
        $tag = Tag::create(
            regionId: $regionId,
            name: $name,
            isActive: $isActive,
            sortOrder: $sortOrder,
        );

        $tag->recordEvent(new TagWasCreated($tag));

        return new self($tag);
    }

    public function rename(TranslatableString $name): self
    {
        $this->tag->changeName($name);
        $this->tag->guard();

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->tag->changeIsActive($isActive);

        return $this;
    }

    public function reorder(SortOrder $sortOrder): self
    {
        $this->tag->changeSortOrder($sortOrder);

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->tag->recordEvent(new TagWasUpdated($this->tag));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->tag->recordEvent(new TagWasDeleted($this->tag->getId()));

        return $this;
    }

    public function getTag(): Tag
    {
        return $this->tag;
    }
}
