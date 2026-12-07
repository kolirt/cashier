<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\BalanceType\BalanceTypeRepositoryInterface;
use App\Domain\Loyalty\Entities\BalanceType\BalanceType;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeCode;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeId;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\BalanceTypeModel;

final class EloquentBalanceTypeRepository extends EloquentRepository implements BalanceTypeRepositoryInterface
{
    public function find(BalanceTypeId $id): ?BalanceType
    {
        /** @var BalanceTypeModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function existsByCode(RegionId $regionId, BalanceTypeCode $code, ?BalanceTypeId $except = null): bool
    {
        return BalanceTypeModel::query()
            ->where('region_id', $regionId->getValueAsBinary())
            ->where('code', $code->getValue())
            ->when(!is_null($except), fn ($query) => $query->where('id', '!=', $except->getValueAsBinary()))
            ->exists();
    }

    public function activeForRegion(RegionId $regionId): array
    {
        return BalanceTypeModel::query()
            ->where('region_id', $regionId->getValueAsBinary())
            ->where('is_active', true)
            ->get()
            ->map(fn (BalanceTypeModel $model) => $model->toEntity())
            ->all();
    }

    public function save(BalanceType $balanceType): void
    {
        if ($balanceType->isCreated()) {
            BalanceTypeModel::query()->create([
                'id' => $balanceType->getId()->getValueAsBinary(),
                'region_id' => $balanceType->getRegionId()->getValueAsBinary(),
                'name' => $balanceType->getName()->toArray(),
                'code' => $balanceType->getCode()->getValue(),
                'order_reward_percent' => $balanceType->getOrderRewardPercent()->getValue(),
                'withdraw_rate' => $balanceType->getWithdrawRate()->getValue(),
                'is_active' => $balanceType->getIsActive()->getValue(),
            ]);
        } elseif ($balanceType->isDirty()) {
            BalanceTypeModel::query()
                ->where('id', $balanceType->getId()->getValueAsBinary())
                ->update($this->onlyDirty($balanceType, [
                    'name' => ['name' => json_encode($balanceType->getName()->toArray(), JSON_UNESCAPED_UNICODE)],
                    'code' => ['code' => $balanceType->getCode()->getValue()],
                    'orderRewardPercent' => ['order_reward_percent' => $balanceType->getOrderRewardPercent()->getValue()],
                    'withdrawRate' => ['withdraw_rate' => $balanceType->getWithdrawRate()->getValue()],
                    'isActive' => ['is_active' => $balanceType->getIsActive()->getValue()],
                ]));
        }

        $balanceType->markAsPersisted();
    }

    public function delete(BalanceTypeId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return BalanceTypeModel::class;
    }
}
