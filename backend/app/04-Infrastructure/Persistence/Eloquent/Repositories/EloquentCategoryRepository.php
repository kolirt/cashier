<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Category\CategoryRepositoryInterface;
use App\Domain\Catalog\Entities\Category\Category;
use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\CategoryModel;

final class EloquentCategoryRepository extends EloquentRepository implements CategoryRepositoryInterface
{
    public function find(CategoryId $id): ?Category
    {
        /** @var CategoryModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function save(Category $category): void
    {
        if ($category->isCreated()) {
            CategoryModel::query()->create([
                'id' => $category->getId()->getValueAsBinary(),
                'region_id' => $category->getRegionId()->getValueAsBinary(),
                'name' => $category->getName()->toArray(),
                'is_active' => $category->getIsActive()->getValue(),
                'sort_order' => $category->getSortOrder()->getValue(),
            ]);
        } elseif ($category->isDirty()) {
            CategoryModel::query()
                ->where('id', $category->getId()->getValueAsBinary())
                ->update($this->onlyDirty($category, [
                    'name' => ['name' => json_encode($category->getName()->toArray(), JSON_UNESCAPED_UNICODE)],
                    'isActive' => ['is_active' => $category->getIsActive()->getValue()],
                    'sortOrder' => ['sort_order' => $category->getSortOrder()->getValue()],
                ]));
        }

        $category->markAsPersisted();
    }

    public function delete(CategoryId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return CategoryModel::class;
    }
}
