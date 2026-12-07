<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Ingredient\IngredientRepositoryInterface;
use App\Domain\Catalog\Entities\Ingredient\Ingredient;
use App\Domain\Catalog\Entities\Ingredient\ValueObjects\IngredientId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\IngredientModel;

final class EloquentIngredientRepository extends EloquentRepository implements IngredientRepositoryInterface
{
    public function find(IngredientId $id): ?Ingredient
    {
        /** @var IngredientModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function save(Ingredient $ingredient): void
    {
        if ($ingredient->isCreated()) {
            IngredientModel::query()->create([
                'id' => $ingredient->getId()->getValueAsBinary(),
                'region_id' => $ingredient->getRegionId()->getValueAsBinary(),
                'frontpad_id' => $ingredient->getFrontpadId()?->getValue(),
                'external_codes' => $ingredient->getExternalCodes()?->toArray(),
                'name' => $ingredient->getName()->toArray(),
                'is_active' => $ingredient->getIsActive()->getValue(),
                'sort_order' => $ingredient->getSortOrder()->getValue(),
            ]);
        } elseif ($ingredient->isDirty()) {
            IngredientModel::query()
                ->where('id', $ingredient->getId()->getValueAsBinary())
                ->update($this->onlyDirty($ingredient, [
                    'name' => ['name' => json_encode($ingredient->getName()->toArray(), JSON_UNESCAPED_UNICODE)],
                    'isActive' => ['is_active' => $ingredient->getIsActive()->getValue()],
                    'sortOrder' => ['sort_order' => $ingredient->getSortOrder()->getValue()],
                    'frontpadId' => ['frontpad_id' => $ingredient->getFrontpadId()?->getValue()],
                    'externalCodes' => [
                        'external_codes' => is_null($ingredient->getExternalCodes())
                            ? null
                            : json_encode($ingredient->getExternalCodes()->toArray(), JSON_UNESCAPED_UNICODE),
                    ],
                ]));
        }

        $ingredient->markAsPersisted();
    }

    public function delete(IngredientId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return IngredientModel::class;
    }
}
