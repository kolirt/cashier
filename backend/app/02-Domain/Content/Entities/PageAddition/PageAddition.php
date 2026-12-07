<?php

declare(strict_types=1);

namespace App\Domain\Content\Entities\PageAddition;

use App\Domain\Content\Entities\Page\ValueObjects\PageId;
use App\Domain\Content\Entities\PageAddition\Traits\PageAdditionGuards;
use App\Domain\Content\Entities\PageAddition\ValueObjects\PageAdditionId;
use App\Domain\Content\ValueObjects\Label;
use App\Domain\Content\ValueObjects\PageAdditionStructure;
use App\Domain\Content\ValueObjects\PageKey;
use App\Domain\Content\ValueObjects\SortOrder;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

/**
 * A page block (port of the medis page_additions): a schema-described content
 * unit. `objectStructure`/`objectData` hold a single set of fields;
 * `arrayStructure`/`arrayData` hold a repeatable list of items. The schema is
 * fixed by the registry (or block author); the CRM editor edits only the data.
 */
final class PageAddition extends Entity
{
    use PageAdditionGuards;

    /**
     * @param  array<string, mixed>|null  $objectData
     * @param  list<array<string, mixed>>|null  $arrayData
     */
    public function __construct(
        protected PageAdditionId $id,
        protected PageId $pageId,
        protected PageKey $key,
        protected Label $title,
        protected ?Label $description,
        protected ?PageAdditionStructure $objectStructure,
        protected ?array $objectData,
        protected ?Label $arrayItemTitle,
        protected ?PageAdditionStructure $arrayStructure,
        protected ?array $arrayData,
        protected SortOrder $sortOrder,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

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
        $date = new DateTimeImmutable;

        $entity = new self(
            id: PageAdditionId::generate(),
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
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->guard();
        $entity->markAsCreated();

        return $entity;
    }

    protected function changeable(): array
    {
        return ['objectData', 'arrayData'];
    }
}
