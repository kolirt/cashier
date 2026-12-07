<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\FiscalCondition\FiscalConditionRepositoryInterface;
use App\Domain\Fiscal\Entities\FiscalCondition\FiscalCondition;
use App\Domain\Fiscal\Entities\FiscalCondition\ValueObjects\FiscalConditionId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\FiscalConditionModel;

final class EloquentFiscalConditionRepository extends EloquentRepository implements FiscalConditionRepositoryInterface
{
    public function find(FiscalConditionId $id): ?FiscalCondition
    {
        /** @var FiscalConditionModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function findMatch(ShopId $shopId, string $paymentType, string $frontpadStatus): ?FiscalCondition
    {
        /** @var FiscalConditionModel|null $model */
        $model = FiscalConditionModel::query()
            ->where('shop_id', $shopId->getValueAsBinary())
            ->where('payment_type', $paymentType)
            ->where('frontpad_status', $frontpadStatus)
            ->first();

        return $model?->toEntity();
    }

    public function existsUnique(
        ShopId $shopId,
        string $paymentType,
        string $frontpadStatus,
        ?FiscalConditionId $except = null,
    ): bool {
        return FiscalConditionModel::query()
            ->where('shop_id', $shopId->getValueAsBinary())
            ->where('payment_type', $paymentType)
            ->where('frontpad_status', $frontpadStatus)
            ->when(!is_null($except), fn ($query) => $query->where('id', '!=', $except->getValueAsBinary()))
            ->exists();
    }

    public function save(FiscalCondition $condition): void
    {
        if ($condition->isCreated()) {
            FiscalConditionModel::query()->create([
                'id' => $condition->getId()->getValueAsBinary(),
                'shop_id' => $condition->getShopId()->getValueAsBinary(),
                'payment_type' => $condition->getPaymentType(),
                'frontpad_status' => $condition->getFrontpadStatus(),
                'only_if_need_client' => $condition->getOnlyIfNeedClient(),
                'cash_register_id' => $condition->getCashRegisterId()->getValueAsBinary(),
            ]);
        } elseif ($condition->isDirty()) {
            FiscalConditionModel::query()
                ->where('id', $condition->getId()->getValueAsBinary())
                ->update($this->onlyDirty($condition, [
                    'paymentType' => ['payment_type' => $condition->getPaymentType()],
                    'frontpadStatus' => ['frontpad_status' => $condition->getFrontpadStatus()],
                    'onlyIfNeedClient' => ['only_if_need_client' => $condition->getOnlyIfNeedClient()],
                    'cashRegisterId' => ['cash_register_id' => $condition->getCashRegisterId()->getValueAsBinary()],
                ]));
        }

        $condition->markAsPersisted();
    }

    public function delete(FiscalConditionId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return FiscalConditionModel::class;
    }
}
