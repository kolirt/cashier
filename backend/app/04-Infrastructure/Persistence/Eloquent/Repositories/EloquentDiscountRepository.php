<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Discount\DiscountRepositoryInterface;
use App\Domain\Promo\Entities\Discount\Discount;
use App\Domain\Promo\Entities\Discount\ValueObjects\DiscountId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\DiscountModel;

final class EloquentDiscountRepository extends EloquentRepository implements DiscountRepositoryInterface
{
    public function find(DiscountId $id): ?Discount
    {
        /** @var DiscountModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function save(Discount $discount): void
    {
        if ($discount->isCreated()) {
            DiscountModel::query()->create([
                'id' => $discount->getId()->getValueAsBinary(),
                'region_id' => $discount->getRegionId()->getValueAsBinary(),
                'product_variation_id' => $discount->getProductVariationId()->getValueAsBinary(),
                'price' => $discount->getPrice()->getValue(),
                'start_at' => $discount->getStartAt(),
                'end_at' => $discount->getEndAt(),
                'quantity' => $discount->getQuantity()?->getValue(),
                'is_active' => $discount->getIsActive()->getValue(),
            ]);
        } elseif ($discount->isDirty()) {
            DiscountModel::query()
                ->where('id', $discount->getId()->getValueAsBinary())
                ->update($this->onlyDirty($discount, [
                    'price' => ['price' => $discount->getPrice()->getValue()],
                    'startAt' => ['start_at' => $discount->getStartAt()],
                    'endAt' => ['end_at' => $discount->getEndAt()],
                    'quantity' => ['quantity' => $discount->getQuantity()?->getValue()],
                    'isActive' => ['is_active' => $discount->getIsActive()->getValue()],
                ]));
        }

        $discount->markAsPersisted();
    }

    public function delete(DiscountId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return DiscountModel::class;
    }
}
