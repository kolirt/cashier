<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Promocode\PromocodeRepositoryInterface;
use App\Domain\Promo\Entities\Promocode\Promocode;
use App\Domain\Promo\Entities\Promocode\ValueObjects\PromocodeId;
use App\Domain\Promo\ValueObjects\PromocodeCode;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\PromocodeModel;
use Illuminate\Support\Facades\DB;

final class EloquentPromocodeRepository extends EloquentRepository implements PromocodeRepositoryInterface
{
    public function find(PromocodeId $id): ?Promocode
    {
        /** @var PromocodeModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function findByCode(RegionId $regionId, PromocodeCode $code): ?Promocode
    {
        /** @var PromocodeModel|null $model */
        $model = PromocodeModel::query()
            ->where('region_id', $regionId->getValueAsBinary())
            ->where('code', $code->getValue())
            ->first();

        return $model?->toEntity();
    }

    public function existsByCode(RegionId $regionId, PromocodeCode $code, ?PromocodeId $except = null): bool
    {
        return PromocodeModel::query()
            ->where('region_id', $regionId->getValueAsBinary())
            ->where('code', $code->getValue())
            ->when(!is_null($except), fn ($query) => $query->where('id', '!=', $except->getValueAsBinary()))
            ->exists();
    }

    public function save(Promocode $promocode): void
    {
        if ($promocode->isCreated()) {
            PromocodeModel::query()->create([
                'id' => $promocode->getId()->getValueAsBinary(),
                'region_id' => $promocode->getRegionId()->getValueAsBinary(),
                'code' => $promocode->getCode()->getValue(),
                'type' => $promocode->getType(),
                'percent' => $promocode->getPercent()?->getValue(),
                'amount' => $promocode->getAmount()?->getValue(),
                'can_used_with_promotions' => $promocode->getCanUsedWithPromotions()->getValue(),
                'is_used_once' => $promocode->getIsUsedOnce()->getValue(),
                'is_personal' => $promocode->getIsPersonal()->getValue(),
                'first_order_only' => $promocode->getFirstOrderOnly()->getValue(),
                'min_order_amount' => $promocode->getMinOrderAmount()?->getValue(),
                'max_discount' => $promocode->getMaxDiscount()?->getValue(),
                'used' => $promocode->getUsed()->getValue(),
                'usage_limit' => $promocode->getLimit()?->getValue(),
                'started_at' => $promocode->getStartedAt(),
                'expired_at' => $promocode->getExpiredAt(),
                'is_active' => $promocode->getIsActive()->getValue(),
            ]);
        } elseif ($promocode->isDirty()) {
            PromocodeModel::query()
                ->where('id', $promocode->getId()->getValueAsBinary())
                ->update($this->onlyDirty($promocode, [
                    'code' => ['code' => $promocode->getCode()->getValue()],
                    'type' => ['type' => $promocode->getType()],
                    'percent' => ['percent' => $promocode->getPercent()?->getValue()],
                    'amount' => ['amount' => $promocode->getAmount()?->getValue()],
                    'canUsedWithPromotions' => [
                        'can_used_with_promotions' => $promocode->getCanUsedWithPromotions()->getValue(),
                    ],
                    'isUsedOnce' => ['is_used_once' => $promocode->getIsUsedOnce()->getValue()],
                    'isPersonal' => ['is_personal' => $promocode->getIsPersonal()->getValue()],
                    'firstOrderOnly' => ['first_order_only' => $promocode->getFirstOrderOnly()->getValue()],
                    'minOrderAmount' => ['min_order_amount' => $promocode->getMinOrderAmount()?->getValue()],
                    'maxDiscount' => ['max_discount' => $promocode->getMaxDiscount()?->getValue()],
                    'used' => ['used' => $promocode->getUsed()->getValue()],
                    'limit' => ['usage_limit' => $promocode->getLimit()?->getValue()],
                    'startedAt' => ['started_at' => $promocode->getStartedAt()],
                    'expiredAt' => ['expired_at' => $promocode->getExpiredAt()],
                    'isActive' => ['is_active' => $promocode->getIsActive()->getValue()],
                ]));
        }

        $this->syncPivots($promocode);

        $promocode->markAsPersisted();
    }

    public function delete(PromocodeId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return PromocodeModel::class;
    }

    private function syncPivots(Promocode $promocode): void
    {
        $promocodeId = $promocode->getId()->getValueAsBinary();

        DB::table('promocode_product')->where('promocode_id', $promocodeId)->delete();

        foreach ($promocode->getProductIds() as $productId) {
            DB::table('promocode_product')->insert([
                'promocode_id' => $promocodeId,
                'product_id' => $productId->getValueAsBinary(),
            ]);
        }

        DB::table('promocode_category')->where('promocode_id', $promocodeId)->delete();

        foreach ($promocode->getCategoryIds() as $categoryId) {
            DB::table('promocode_category')->insert([
                'promocode_id' => $promocodeId,
                'category_id' => $categoryId->getValueAsBinary(),
            ]);
        }
    }
}
