<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\DeliveryMethod\DeliveryMethodRepositoryInterface;
use App\Domain\ShopManagement\Entities\DeliveryMethod\DeliveryMethod;
use App\Domain\ShopManagement\Entities\DeliveryMethod\ValueObjects\DeliveryMethodId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\DeliveryMethodModel;

final class EloquentDeliveryMethodRepository extends EloquentRepository implements DeliveryMethodRepositoryInterface
{
    public function find(DeliveryMethodId $id): ?DeliveryMethod
    {
        /** @var DeliveryMethodModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function save(DeliveryMethod $deliveryMethod): void
    {
        if ($deliveryMethod->isCreated()) {
            DeliveryMethodModel::query()->create([
                'id' => $deliveryMethod->getId()->getValueAsBinary(),
                'region_id' => $deliveryMethod->getRegionId()->getValueAsBinary(),
                'name' => $deliveryMethod->getName()->toArray(),
                'type' => $deliveryMethod->getType()->getValue(),
                'is_active' => $deliveryMethod->getIsActive()->getValue(),
                'sort_order' => $deliveryMethod->getSortOrder()->getValue(),
            ]);
        } elseif ($deliveryMethod->isDirty()) {
            DeliveryMethodModel::query()
                ->where('id', $deliveryMethod->getId()->getValueAsBinary())
                ->update($this->onlyDirty($deliveryMethod, [
                    'name' => ['name' => json_encode($deliveryMethod->getName()->toArray(), JSON_UNESCAPED_UNICODE)],
                    'type' => ['type' => $deliveryMethod->getType()->getValue()],
                    'isActive' => ['is_active' => $deliveryMethod->getIsActive()->getValue()],
                    'sortOrder' => ['sort_order' => $deliveryMethod->getSortOrder()->getValue()],
                ]));
        }

        $deliveryMethod->markAsPersisted();
    }

    public function delete(DeliveryMethodId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return DeliveryMethodModel::class;
    }
}
