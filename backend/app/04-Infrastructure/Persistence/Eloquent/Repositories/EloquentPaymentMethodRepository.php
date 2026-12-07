<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\PaymentMethod\PaymentMethodRepositoryInterface;
use App\Domain\ShopManagement\Entities\PaymentMethod\Enums\PaymentMethodType;
use App\Domain\ShopManagement\Entities\PaymentMethod\PaymentMethod;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\PaymentMethodId;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\PaymentMethodModel;

final class EloquentPaymentMethodRepository extends EloquentRepository implements PaymentMethodRepositoryInterface
{
    public function find(PaymentMethodId $id): ?PaymentMethod
    {
        /** @var PaymentMethodModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function firstForRegion(RegionId $regionId, ?PaymentMethodType $type = null): ?PaymentMethod
    {
        /** @var PaymentMethodModel|null $model */
        $model = PaymentMethodModel::query()
            ->where('region_id', $regionId->getValueAsBinary())
            ->where('is_active', true)
            ->when(!is_null($type), fn ($query) => $query->where('type', $type->getValue()))
            ->orderBy('sort_order')
            ->first();

        return $model?->toEntity();
    }

    public function save(PaymentMethod $paymentMethod): void
    {
        if ($paymentMethod->isCreated()) {
            // `create()` runs attribute casts, so `wayforpay_config` is stored
            // as encrypted ciphertext (or a plain NULL when absent).
            PaymentMethodModel::query()->create([
                'id' => $paymentMethod->getId()->getValueAsBinary(),
                'region_id' => $paymentMethod->getRegionId()->getValueAsBinary(),
                'name' => $paymentMethod->getName()->toArray(),
                'type' => $paymentMethod->getType()->getValue(),
                'wayforpay_config' => $paymentMethod->getWayforpayConfig()?->toArray(),
                'checkbox_payment_type' => $paymentMethod->getCheckboxPaymentType()->getValue(),
                'is_active' => $paymentMethod->getIsActive()->getValue(),
                'sort_order' => $paymentMethod->getSortOrder()->getValue(),
            ]);
        } elseif ($paymentMethod->isDirty()) {
            // Updates go through a hydrated model instance so attribute casts
            // run: the query builder's array `update()` bypasses casts and
            // would write the `wayforpay_config` plaintext to the column.
            /** @var PaymentMethodModel $model */
            $model = PaymentMethodModel::query()
                ->whereKey($paymentMethod->getId()->getValueAsBinary())
                ->firstOrFail();

            if ($paymentMethod->isPropertyDirty('name')) {
                $model->name = $paymentMethod->getName()->toArray();
            }

            if ($paymentMethod->isPropertyDirty('type')) {
                $model->type = $paymentMethod->getType();
            }

            if ($paymentMethod->isPropertyDirty('checkboxPaymentType')) {
                $model->checkbox_payment_type = $paymentMethod->getCheckboxPaymentType()->getValue();
            }

            if ($paymentMethod->isPropertyDirty('wayforpayConfig')) {
                $model->wayforpay_config = $paymentMethod->getWayforpayConfig()?->toArray();
            }

            if ($paymentMethod->isPropertyDirty('isActive')) {
                $model->is_active = $paymentMethod->getIsActive()->getValue();
            }

            if ($paymentMethod->isPropertyDirty('sortOrder')) {
                $model->sort_order = $paymentMethod->getSortOrder()->getValue();
            }

            $model->save();
        }

        $paymentMethod->markAsPersisted();
    }

    public function delete(PaymentMethodId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return PaymentMethodModel::class;
    }
}
