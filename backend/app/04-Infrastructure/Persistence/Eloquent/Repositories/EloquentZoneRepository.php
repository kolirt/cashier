<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Zone\ZoneRepositoryInterface;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneId;
use App\Domain\ShopManagement\Entities\Zone\Zone;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\ZoneModel;

final class EloquentZoneRepository extends EloquentRepository implements ZoneRepositoryInterface
{
    public function find(ZoneId $id): ?Zone
    {
        /** @var ZoneModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function save(Zone $zone): void
    {
        if ($zone->isCreated()) {
            ZoneModel::query()->create([
                'id' => $zone->getId()->getValueAsBinary(),
                'kitchen_id' => $zone->getKitchenId()->getValueAsBinary(),
                'name' => $zone->getName()->getValue(),
                'color' => $zone->getColor()?->getValue(),
                'paths' => $zone->getPaths()->toArray(),
                'delivery_price' => $zone->getDeliveryPrice()->getValue(),
                'min_order_amount' => $zone->getMinOrderAmount()->getValue(),
                'free_delivery_from' => $zone->getFreeDeliveryFrom()?->getValue(),
                'is_active' => $zone->getIsActive()->getValue(),
            ]);
        } elseif ($zone->isDirty()) {
            ZoneModel::query()
                ->where('id', $zone->getId()->getValueAsBinary())
                ->update($this->onlyDirty($zone, [
                    'name' => ['name' => $zone->getName()->getValue()],
                    'color' => ['color' => $zone->getColor()?->getValue()],
                    'paths' => ['paths' => json_encode($zone->getPaths()->toArray())],
                    'deliveryPrice' => ['delivery_price' => $zone->getDeliveryPrice()->getValue()],
                    'minOrderAmount' => ['min_order_amount' => $zone->getMinOrderAmount()->getValue()],
                    'freeDeliveryFrom' => ['free_delivery_from' => $zone->getFreeDeliveryFrom()?->getValue()],
                    'isActive' => ['is_active' => $zone->getIsActive()->getValue()],
                ]));
        }

        $zone->markAsPersisted();
    }

    public function delete(ZoneId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return ZoneModel::class;
    }
}
