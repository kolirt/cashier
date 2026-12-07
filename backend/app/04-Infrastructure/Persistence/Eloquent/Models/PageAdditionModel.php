<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Content\Entities\Page\ValueObjects\PageId;
use App\Domain\Content\Entities\PageAddition\PageAddition;
use App\Domain\Content\Entities\PageAddition\ValueObjects\PageAdditionId;
use App\Domain\Content\ValueObjects\Label;
use App\Domain\Content\ValueObjects\PageAdditionStructure;
use App\Domain\Content\ValueObjects\PageKey;
use App\Domain\Content\ValueObjects\SortOrder;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use DateTimeImmutable;

class PageAdditionModel extends ModelWithUlid
{
    protected $table = 'page_additions';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'page_id',
        'key',
        'title',
        'description',
        'array_item_title',
        'object_structure',
        'object_data',
        'array_structure',
        'array_data',
        'sort_order',
    ];

    protected $casts = [
        'object_structure' => 'array',
        'object_data' => 'array',
        'array_structure' => 'array',
        'array_data' => 'array',
        'sort_order' => 'integer',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): PageAddition
    {
        return new PageAddition(
            id: PageAdditionId::fromBinary($this->id),
            pageId: PageId::fromBinary($this->page_id),
            key: PageKey::fromString($this->key),
            title: Label::fromString($this->title),
            description: Label::fromOptionalString($this->description),
            objectStructure: PageAdditionStructure::fromOptionalArray($this->object_structure),
            objectData: $this->object_data,
            arrayItemTitle: Label::fromOptionalString($this->array_item_title),
            arrayStructure: PageAdditionStructure::fromOptionalArray($this->array_structure),
            arrayData: $this->array_data,
            sortOrder: SortOrder::fromInt($this->sort_order ?? 0),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
