<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Domain\ShopManagement\Entities\Kitchen\Kitchen;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\GlovoStoreId;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\KitchenModel;

final class EloquentKitchenRepository extends EloquentRepository implements KitchenRepositoryInterface
{
    public function find(KitchenId $id): ?Kitchen
    {
        /** @var KitchenModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function findByGlovoStoreId(GlovoStoreId $storeId): ?Kitchen
    {
        /** @var KitchenModel|null $model */
        $model = KitchenModel::query()
            ->where('glovo_store_id', $storeId->getValue())
            ->first();

        return $model?->toEntity();
    }

    public function save(Kitchen $kitchen): void
    {
        if ($kitchen->isCreated()) {
            KitchenModel::query()->create([
                'id' => $kitchen->getId()->getValueAsBinary(),
                'region_id' => $kitchen->getRegionId()->getValueAsBinary(),
                'name' => $kitchen->getName()->getValue(),
                'frontpad_affiliate' => $kitchen->getFrontpadAffiliate()?->getValue(),
                'frontpad_point' => $kitchen->getFrontpadPoint()?->getValue(),
                'glovo_store_id' => $kitchen->getGlovoStoreId()?->getValue(),
                'address' => $kitchen->getAddress()?->getValue(),
                'lat' => $kitchen->getCoordinates()?->getLat(),
                'lon' => $kitchen->getCoordinates()?->getLon(),
                'is_active' => $kitchen->getIsActive()->getValue(),
            ]);
        } elseif ($kitchen->isDirty()) {
            KitchenModel::query()
                ->where('id', $kitchen->getId()->getValueAsBinary())
                ->update($this->onlyDirty($kitchen, [
                    'name' => ['name' => $kitchen->getName()->getValue()],
                    'frontpadAffiliate' => ['frontpad_affiliate' => $kitchen->getFrontpadAffiliate()?->getValue()],
                    'frontpadPoint' => ['frontpad_point' => $kitchen->getFrontpadPoint()?->getValue()],
                    'glovoStoreId' => ['glovo_store_id' => $kitchen->getGlovoStoreId()?->getValue()],
                    'address' => ['address' => $kitchen->getAddress()?->getValue()],
                    'coordinates' => [
                        'lat' => $kitchen->getCoordinates()?->getLat(),
                        'lon' => $kitchen->getCoordinates()?->getLon(),
                    ],
                    'isActive' => ['is_active' => $kitchen->getIsActive()->getValue()],
                ]));
        }

        $kitchen->markAsPersisted();
    }

    public function delete(KitchenId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return KitchenModel::class;
    }
}
