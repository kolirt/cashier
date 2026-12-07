<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\PageAddition\PageAdditionRepositoryInterface;
use App\Domain\Content\Entities\Page\ValueObjects\PageId;
use App\Domain\Content\Entities\PageAddition\PageAddition;
use App\Domain\Content\Entities\PageAddition\ValueObjects\PageAdditionId;
use App\Infrastructure\Persistence\Eloquent\Models\PageAdditionModel;

final class EloquentPageAdditionRepository implements PageAdditionRepositoryInterface
{
    public function find(PageAdditionId $id): ?PageAddition
    {
        /** @var PageAdditionModel|null $model */
        $model = PageAdditionModel::query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function listByPage(PageId $pageId): array
    {
        return PageAdditionModel::query()
            ->where('page_id', $pageId->getValueAsBinary())
            ->orderBy('sort_order')
            ->get()
            ->map(fn (PageAdditionModel $model) => $model->toEntity())
            ->all();
    }

    public function save(PageAddition $addition): void
    {
        if ($addition->isCreated()) {
            PageAdditionModel::query()->create([
                'id' => $addition->getId()->getValueAsBinary(),
                'page_id' => $addition->getPageId()->getValueAsBinary(),
                'key' => $addition->getKey()->getValue(),
                'title' => $addition->getTitle()->getValue(),
                'description' => $addition->getDescription()?->getValue(),
                'array_item_title' => $addition->getArrayItemTitle()?->getValue(),
                'object_structure' => $addition->getObjectStructure()?->toArray(),
                'object_data' => $addition->getObjectData(),
                'array_structure' => $addition->getArrayStructure()?->toArray(),
                'array_data' => $addition->getArrayData(),
                'sort_order' => $addition->getSortOrder()->getValue(),
            ]);
        } elseif ($addition->isDirty()) {
            $data = ['updated_at' => $addition->getUpdatedAt()];

            if ($addition->isPropertyDirty('objectData')) {
                $data['object_data'] = is_null($addition->getObjectData())
                    ? null
                    : json_encode($addition->getObjectData(), JSON_UNESCAPED_UNICODE);
            }

            if ($addition->isPropertyDirty('arrayData')) {
                $data['array_data'] = is_null($addition->getArrayData())
                    ? null
                    : json_encode($addition->getArrayData(), JSON_UNESCAPED_UNICODE);
            }

            PageAdditionModel::query()
                ->where('id', $addition->getId()->getValueAsBinary())
                ->update($data);
        }

        $addition->markAsPersisted();
    }
}
