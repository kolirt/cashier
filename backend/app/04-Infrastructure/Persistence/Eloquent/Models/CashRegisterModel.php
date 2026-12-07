<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Fiscal\Entities\CashRegister\CashRegister;
use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use DateTimeImmutable;

class CashRegisterModel extends ModelWithUlid
{
    protected $table = 'cash_registers';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'name',
        'checkbox_config',
        'is_production',
        'enable_cash',
        'enable_email_notification',
        'enable_sms_notification',
        'privat24_config',
        'shop_id',
        'is_active',
    ];

    protected $casts = [
        'checkbox_config' => 'encrypted:array',
        'privat24_config' => 'encrypted:array',
        'is_production' => 'boolean',
        'enable_cash' => 'boolean',
        'enable_email_notification' => 'boolean',
        'enable_sms_notification' => 'boolean',
        'is_active' => 'boolean',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): CashRegister
    {
        return new CashRegister(
            id: CashRegisterId::fromBinary($this->id),
            name: (string) $this->name,
            checkboxConfig: $this->checkbox_config,
            isProduction: (bool) $this->is_production,
            enableCash: (bool) $this->enable_cash,
            enableEmailNotification: (bool) $this->enable_email_notification,
            enableSmsNotification: (bool) $this->enable_sms_notification,
            privat24Config: $this->privat24_config,
            shopId: is_null($this->shop_id) ? null : ShopId::fromBinary($this->shop_id),
            isActive: (bool) $this->is_active,
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
