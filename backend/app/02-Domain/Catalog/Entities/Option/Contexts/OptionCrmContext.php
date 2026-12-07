<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Option\Contexts;

use App\Domain\Catalog\Entities\Option\Events\OptionWasCreated;
use App\Domain\Catalog\Entities\Option\Events\OptionWasDeleted;
use App\Domain\Catalog\Entities\Option\Events\OptionWasUpdated;
use App\Domain\Catalog\Entities\Option\Option;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\ValueObjects\TranslatableString;

final readonly class OptionCrmContext
{
    public function __construct(
        private Option $option,
    ) {}

    public static function create(
        RegionId $regionId,
        TranslatableString $name,
        IsActive $isActive,
        SortOrder $sortOrder,
    ): self {
        $option = Option::create(
            regionId: $regionId,
            name: $name,
            isActive: $isActive,
            sortOrder: $sortOrder,
        );

        $option->recordEvent(new OptionWasCreated($option));

        return new self($option);
    }

    public function rename(TranslatableString $name): self
    {
        $this->option->changeName($name);
        $this->option->guard();

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->option->changeIsActive($isActive);

        return $this;
    }

    public function reorder(SortOrder $sortOrder): self
    {
        $this->option->changeSortOrder($sortOrder);

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->option->recordEvent(new OptionWasUpdated($this->option));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->option->recordEvent(new OptionWasDeleted($this->option->getId()));

        return $this;
    }

    public function getOption(): Option
    {
        return $this->option;
    }
}
