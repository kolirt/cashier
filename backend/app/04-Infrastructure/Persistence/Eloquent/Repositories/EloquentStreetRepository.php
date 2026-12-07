<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Street\StreetRepositoryInterface;
use App\Domain\ShopManagement\Entities\Street\Street;
use App\Domain\ShopManagement\Entities\Street\ValueObjects\StreetId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\StreetModel;

final class EloquentStreetRepository extends EloquentRepository implements StreetRepositoryInterface
{
    public function find(StreetId $id): ?Street
    {
        /** @var StreetModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function save(Street $street): void
    {
        if ($street->isCreated()) {
            StreetModel::query()->create([
                'id' => $street->getId()->getValueAsBinary(),
                'city_id' => $street->getCityId()->getValueAsBinary(),
                'name' => $street->getName()->toArray(),
                'is_active' => $street->getIsActive()->getValue(),
            ]);
        } elseif ($street->isDirty()) {
            StreetModel::query()
                ->where('id', $street->getId()->getValueAsBinary())
                ->update($this->onlyDirty($street, [
                    'name' => ['name' => json_encode($street->getName()->toArray(), JSON_UNESCAPED_UNICODE)],
                    'isActive' => ['is_active' => $street->getIsActive()->getValue()],
                ]));
        }

        $street->markAsPersisted();
    }

    public function delete(StreetId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return StreetModel::class;
    }
}
