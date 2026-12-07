<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Domain\ShopManagement\Entities\Region\Region;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;

final class EloquentRegionRepository extends EloquentRepository implements RegionRepositoryInterface
{
    public function find(RegionId $id): ?Region
    {
        /** @var RegionModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function save(Region $region): void
    {
        if ($region->isCreated()) {
            RegionModel::query()->create([
                'id' => $region->getId()->getValueAsBinary(),
                'shop_id' => $region->getShopId()->getValueAsBinary(),
                'name' => $region->getName()->toArray(),
                'is_active' => $region->getIsActive()->getValue(),
                'sort_order' => $region->getSortOrder()->getValue(),
            ]);
        } elseif ($region->isDirty()) {
            RegionModel::query()
                ->where('id', $region->getId()->getValueAsBinary())
                ->update($this->onlyDirty($region, [
                    'name' => ['name' => json_encode($region->getName()->toArray(), JSON_UNESCAPED_UNICODE)],
                    'isActive' => ['is_active' => $region->getIsActive()->getValue()],
                    'sortOrder' => ['sort_order' => $region->getSortOrder()->getValue()],
                ]));
        }

        $region->markAsPersisted();
    }

    public function delete(RegionId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return RegionModel::class;
    }
}
