<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\City\CityRepositoryInterface;
use App\Domain\ShopManagement\Entities\City\City;
use App\Domain\ShopManagement\Entities\City\ValueObjects\CityId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\CityModel;

final class EloquentCityRepository extends EloquentRepository implements CityRepositoryInterface
{
    public function find(CityId $id): ?City
    {
        /** @var CityModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function save(City $city): void
    {
        if ($city->isCreated()) {
            CityModel::query()->create([
                'id' => $city->getId()->getValueAsBinary(),
                'region_id' => $city->getRegionId()->getValueAsBinary(),
                'name' => $city->getName()->toArray(),
                'is_active' => $city->getIsActive()->getValue(),
                'sort_order' => $city->getSortOrder()->getValue(),
            ]);
        } elseif ($city->isDirty()) {
            CityModel::query()
                ->where('id', $city->getId()->getValueAsBinary())
                ->update($this->onlyDirty($city, [
                    'name' => ['name' => json_encode($city->getName()->toArray(), JSON_UNESCAPED_UNICODE)],
                    'isActive' => ['is_active' => $city->getIsActive()->getValue()],
                    'sortOrder' => ['sort_order' => $city->getSortOrder()->getValue()],
                ]));
        }

        $city->markAsPersisted();
    }

    public function delete(CityId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return CityModel::class;
    }
}
