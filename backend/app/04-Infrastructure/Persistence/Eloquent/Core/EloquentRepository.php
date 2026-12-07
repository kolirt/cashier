<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Core;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Shared\Entities\Entity;
use App\Shared\PaginatedResult;
use Closure;
use Illuminate\Database\Eloquent\Builder;

abstract class EloquentRepository
{
    /** @var array<CriteriaInterface> */
    protected array $criteria = [];

    protected bool $shouldLockForUpdate = false;

    public function withCriteria(CriteriaInterface $criteria): static
    {
        $clone = clone $this;
        $clone->criteria[] = $criteria;

        return $clone;
    }

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static
    {
        if (!$condition) {
            return $this;
        }

        $resolved = $criteria instanceof Closure ? $criteria() : $criteria;

        $clone = clone $this;
        $clone->criteria[] = $resolved;

        return $clone;
    }

    public function lockForUpdate(): static
    {
        $clone = clone $this;
        $clone->shouldLockForUpdate = true;

        return $clone;
    }

    /** @return PaginatedResult<object> */
    public function paginate(int $page, int $perPage): PaginatedResult
    {
        $query = $this->query();
        $total = $query->count();

        $items = $query
            ->forPage($page, $perPage)
            ->get()
            ->map(fn (Model $model) => $model->toEntity())
            ->all();

        return new PaginatedResult(
            items: $items,
            total: $total,
            page: $page,
            perPage: $perPage,
        );
    }

    protected function query(): Builder
    {
        $query = ($this->model())::query();

        foreach ($this->criteria as $criteria) {
            $query = CriteriaResolver::resolve($criteria)->apply($query);
        }

        if ($this->shouldLockForUpdate) {
            $query->lockForUpdate();
        }

        return $query;
    }

    /** @return class-string<Model> */
    abstract protected function model(): string;

    /** @return array<object> */
    public function get(): array
    {
        return $this->query()
            ->get()
            ->map(fn (Model $model) => $model->toEntity())
            ->all();
    }

    /** @return array<string, object> */
    public function eagerLoad(): array
    {
        $items = $this->query()
            ->get()
            ->map(fn (Model $model) => $model->toEntity())
            ->all();

        return array_map_kv($items, fn (object $entity) => [$entity->getId()->getValueAsString(), $entity]);
    }

    public function total(): int
    {
        return $this->query()->count();
    }

    /**
     * Filter update data to only include columns for dirty properties.
     *
     * @param  array<string, mixed>  $propertyColumnMap  Maps entity property names to [column => value]
     * @return array<string, mixed> Filtered columns + values for dirty properties only
     */
    protected function onlyDirty(Entity $entity, array $propertyColumnMap): array
    {
        $data = ['updated_at' => $entity->getUpdatedAt()];

        foreach ($propertyColumnMap as $property => $columnValue) {
            if ($entity->isPropertyDirty($property)) {
                foreach ($columnValue as $column => $value) {
                    $data[$column] = $value;
                }
            }
        }

        return $data;
    }
}
