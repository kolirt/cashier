<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Domain\Fiscal\Entities\CashRegister\CashRegister;
use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\CashRegisterModel;

final class EloquentCashRegisterRepository extends EloquentRepository implements CashRegisterRepositoryInterface
{
    public function find(CashRegisterId $id): ?CashRegister
    {
        /** @var CashRegisterModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function allActive(): array
    {
        return CashRegisterModel::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (CashRegisterModel $model) => $model->toEntity())
            ->all();
    }

    public function save(CashRegister $cashRegister): void
    {
        if ($cashRegister->isCreated()) {
            CashRegisterModel::query()->create([
                'id' => $cashRegister->getId()->getValueAsBinary(),
                'name' => $cashRegister->getName(),
                'checkbox_config' => $cashRegister->getCheckboxConfig(),
                'is_production' => $cashRegister->getIsProduction(),
                'enable_cash' => $cashRegister->getEnableCash(),
                'enable_email_notification' => $cashRegister->getEnableEmailNotification(),
                'enable_sms_notification' => $cashRegister->getEnableSmsNotification(),
                'privat24_config' => $cashRegister->getPrivat24Config(),
                'shop_id' => $cashRegister->getShopId()?->getValueAsBinary(),
                'is_active' => $cashRegister->getIsActive(),
            ]);
        } elseif ($cashRegister->isDirty()) {
            /** @var CashRegisterModel|null $model */
            $model = CashRegisterModel::query()->find($cashRegister->getId()->getValueAsBinary());

            if (!is_null($model)) {
                // Attribute-level save (not a query-builder update) so the
                // encrypted:array casts on the config columns are applied.
                $dirty = $this->onlyDirty($cashRegister, [
                    'name' => ['name' => $cashRegister->getName()],
                    'checkboxConfig' => ['checkbox_config' => $cashRegister->getCheckboxConfig()],
                    'isProduction' => ['is_production' => $cashRegister->getIsProduction()],
                    'enableCash' => ['enable_cash' => $cashRegister->getEnableCash()],
                    'enableEmailNotification' => ['enable_email_notification' => $cashRegister->getEnableEmailNotification()],
                    'enableSmsNotification' => ['enable_sms_notification' => $cashRegister->getEnableSmsNotification()],
                    'privat24Config' => ['privat24_config' => $cashRegister->getPrivat24Config()],
                    'shopId' => ['shop_id' => $cashRegister->getShopId()?->getValueAsBinary()],
                    'isActive' => ['is_active' => $cashRegister->getIsActive()],
                ]);

                unset($dirty['updated_at']);

                foreach ($dirty as $column => $value) {
                    $model->setAttribute($column, $value);
                }

                $model->save();
            }
        }

        $cashRegister->markAsPersisted();
    }

    public function delete(CashRegisterId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return CashRegisterModel::class;
    }
}
