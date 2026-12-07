<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Domain\Fiscal\Entities\FiscalCondition\FiscalCondition;
use App\Domain\Fiscal\Entities\FiscalCondition\ValueObjects\FiscalConditionId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use DateTimeImmutable;

class FiscalConditionModel extends ModelWithUlid
{
    protected $table = 'fiscal_conditions';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'shop_id',
        'payment_type',
        'frontpad_status',
        'only_if_need_client',
        'cash_register_id',
    ];

    protected $casts = [
        'only_if_need_client' => 'boolean',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): FiscalCondition
    {
        return new FiscalCondition(
            id: FiscalConditionId::fromBinary($this->id),
            shopId: ShopId::fromBinary($this->shop_id),
            paymentType: (string) $this->payment_type,
            frontpadStatus: (string) $this->frontpad_status,
            onlyIfNeedClient: (bool) $this->only_if_need_client,
            cashRegisterId: CashRegisterId::fromBinary($this->cash_register_id),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
