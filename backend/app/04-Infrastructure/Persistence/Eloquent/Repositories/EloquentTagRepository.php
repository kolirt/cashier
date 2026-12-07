<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Tag\TagRepositoryInterface;
use App\Domain\Catalog\Entities\Tag\Tag;
use App\Domain\Catalog\Entities\Tag\ValueObjects\TagId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\TagModel;

final class EloquentTagRepository extends EloquentRepository implements TagRepositoryInterface
{
    public function find(TagId $id): ?Tag
    {
        /** @var TagModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function save(Tag $tag): void
    {
        if ($tag->isCreated()) {
            TagModel::query()->create([
                'id' => $tag->getId()->getValueAsBinary(),
                'region_id' => $tag->getRegionId()->getValueAsBinary(),
                'name' => $tag->getName()->toArray(),
                'is_active' => $tag->getIsActive()->getValue(),
                'sort_order' => $tag->getSortOrder()->getValue(),
            ]);
        } elseif ($tag->isDirty()) {
            TagModel::query()
                ->where('id', $tag->getId()->getValueAsBinary())
                ->update($this->onlyDirty($tag, [
                    'name' => ['name' => json_encode($tag->getName()->toArray(), JSON_UNESCAPED_UNICODE)],
                    'isActive' => ['is_active' => $tag->getIsActive()->getValue()],
                    'sortOrder' => ['sort_order' => $tag->getSortOrder()->getValue()],
                ]));
        }

        $tag->markAsPersisted();
    }

    public function delete(TagId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return TagModel::class;
    }
}
