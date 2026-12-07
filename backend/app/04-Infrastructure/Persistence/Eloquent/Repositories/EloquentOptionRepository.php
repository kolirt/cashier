<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Option\OptionRepositoryInterface;
use App\Domain\Catalog\Entities\Option\Option;
use App\Domain\Catalog\Entities\Option\ValueObjects\OptionId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\OptionModel;

final class EloquentOptionRepository extends EloquentRepository implements OptionRepositoryInterface
{
    public function find(OptionId $id): ?Option
    {
        /** @var OptionModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function save(Option $option): void
    {
        if ($option->isCreated()) {
            OptionModel::query()->create([
                'id' => $option->getId()->getValueAsBinary(),
                'region_id' => $option->getRegionId()->getValueAsBinary(),
                'name' => $option->getName()->toArray(),
                'is_active' => $option->getIsActive()->getValue(),
                'sort_order' => $option->getSortOrder()->getValue(),
            ]);
        } elseif ($option->isDirty()) {
            OptionModel::query()
                ->where('id', $option->getId()->getValueAsBinary())
                ->update($this->onlyDirty($option, [
                    'name' => ['name' => json_encode($option->getName()->toArray(), JSON_UNESCAPED_UNICODE)],
                    'isActive' => ['is_active' => $option->getIsActive()->getValue()],
                    'sortOrder' => ['sort_order' => $option->getSortOrder()->getValue()],
                ]));
        }

        $option->markAsPersisted();
    }

    public function delete(OptionId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return OptionModel::class;
    }
}
