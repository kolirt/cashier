<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Promotion\PromotionRepositoryInterface;
use App\Domain\Promo\Entities\Promotion\Promotion;
use App\Domain\Promo\Entities\Promotion\ValueObjects\PromotionId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\PromotionModel;
use Illuminate\Support\Facades\DB;

final class EloquentPromotionRepository extends EloquentRepository implements PromotionRepositoryInterface
{
    public function find(PromotionId $id): ?Promotion
    {
        /** @var PromotionModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function save(Promotion $promotion): void
    {
        if ($promotion->isCreated()) {
            PromotionModel::query()->create([
                'id' => $promotion->getId()->getValueAsBinary(),
                'region_id' => $promotion->getRegionId()->getValueAsBinary(),
                'name' => $promotion->getName()->toArray(),
                'nth' => $promotion->getNth()->getValue(),
                'percent' => $promotion->getPercent()->getValue(),
                'schedule' => $promotion->getSchedule()?->toArray(),
                'group_key' => $promotion->getGroupKey()?->getValue(),
                'is_active' => $promotion->getIsActive()->getValue(),
            ]);
        } elseif ($promotion->isDirty()) {
            PromotionModel::query()
                ->where('id', $promotion->getId()->getValueAsBinary())
                ->update($this->onlyDirty($promotion, [
                    'name' => ['name' => json_encode($promotion->getName()->toArray(), JSON_UNESCAPED_UNICODE)],
                    'nth' => ['nth' => $promotion->getNth()->getValue()],
                    'percent' => ['percent' => $promotion->getPercent()->getValue()],
                    'schedule' => [
                        'schedule' => is_null($promotion->getSchedule())
                            ? null
                            : json_encode($promotion->getSchedule()->toArray(), JSON_UNESCAPED_UNICODE),
                    ],
                    'groupKey' => ['group_key' => $promotion->getGroupKey()?->getValue()],
                    'isActive' => ['is_active' => $promotion->getIsActive()->getValue()],
                ]));
        }

        $this->syncPivots($promotion);

        $promotion->markAsPersisted();
    }

    public function delete(PromotionId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return PromotionModel::class;
    }

    private function syncPivots(Promotion $promotion): void
    {
        $promotionId = $promotion->getId()->getValueAsBinary();

        DB::table('promotion_category')->where('promotion_id', $promotionId)->delete();

        foreach ($promotion->getCategoryIds() as $categoryId) {
            DB::table('promotion_category')->insert([
                'promotion_id' => $promotionId,
                'category_id' => $categoryId->getValueAsBinary(),
            ]);
        }
    }
}
