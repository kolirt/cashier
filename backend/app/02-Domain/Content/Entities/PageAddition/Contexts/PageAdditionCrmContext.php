<?php

declare(strict_types=1);

namespace App\Domain\Content\Entities\PageAddition\Contexts;

use App\Domain\Content\Entities\Page\ValueObjects\PageId;
use App\Domain\Content\Entities\PageAddition\PageAddition;
use App\Domain\Content\ValueObjects\Label;
use App\Domain\Content\ValueObjects\PageAdditionStructure;
use App\Domain\Content\ValueObjects\PageKey;
use App\Domain\Content\ValueObjects\SortOrder;

/**
 * Block mutations. Blocks are part of the page aggregate: lifecycle events
 * (PageWasUpdated, ...) are recorded on the Page by the PageCrmContext.
 */
final readonly class PageAdditionCrmContext
{
    public function __construct(
        private PageAddition $addition,
    ) {}

    /**
     * @param  array<string, mixed>|null  $objectData
     * @param  list<array<string, mixed>>|null  $arrayData
     */
    public static function create(
        PageId $pageId,
        PageKey $key,
        Label $title,
        ?Label $description,
        ?PageAdditionStructure $objectStructure,
        ?array $objectData,
        ?Label $arrayItemTitle,
        ?PageAdditionStructure $arrayStructure,
        ?array $arrayData,
        SortOrder $sortOrder,
    ): self {
        return new self(PageAddition::create(
            pageId: $pageId,
            key: $key,
            title: $title,
            description: $description,
            objectStructure: $objectStructure,
            objectData: $objectData,
            arrayItemTitle: $arrayItemTitle,
            arrayStructure: $arrayStructure,
            arrayData: $arrayData,
            sortOrder: $sortOrder,
        ));
    }

    /**
     * Replace the block data; the shape is guarded against the schema.
     *
     * @param  array<string, mixed>|null  $objectData
     * @param  list<array<string, mixed>>|null  $arrayData
     */
    public function updateData(?array $objectData, ?array $arrayData): self
    {
        $this->addition->changeObjectData($objectData);
        $this->addition->changeArrayData($arrayData);
        $this->addition->guard();

        return $this;
    }

    public function getAddition(): PageAddition
    {
        return $this->addition;
    }
}
