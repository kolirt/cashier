<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Example\ExampleRepositoryInterface;
use App\Domain\Example\Entities\Example\Example;
use App\Domain\Example\Entities\Example\ValueObjects\ExampleId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\ExampleModel;

final class EloquentExampleRepository extends EloquentRepository implements ExampleRepositoryInterface
{
    public function find(ExampleId $id): ?Example
    {
        /** @var ExampleModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function save(Example $example): void
    {
        if ($example->isCreated()) {
            ExampleModel::query()->create([
                'id' => $example->getId()->getValueAsBinary(),
                'name' => $example->getName()->getValue(),
                'updated_at' => $example->getUpdatedAt(),
                'created_at' => $example->getCreatedAt(),
            ]);
        } elseif ($example->isDirty()) {
            ExampleModel::query()
                ->where('id', $example->getId()->getValueAsBinary())
                ->update($this->onlyDirty($example, [
                    'name' => ['name' => $example->getName()->getValue()],
                ]));
        }

        $example->markAsPersisted();
    }

    public function delete(ExampleId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return ExampleModel::class;
    }
}
