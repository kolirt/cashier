<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Loyalty\Entities\BalanceType\BalanceType;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeCode;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeId;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\OrderRewardPercent;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\WithdrawRate;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;

class BalanceTypeModel extends ModelWithUlid
{
    protected $table = 'balance_types';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'region_id',
        'name',
        'code',
        'order_reward_percent',
        'withdraw_rate',
        'is_active',
    ];

    protected $casts = [
        'name' => 'array',
        'order_reward_percent' => 'integer',
        'withdraw_rate' => 'integer',
        'is_active' => 'boolean',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): BalanceType
    {
        return new BalanceType(
            id: BalanceTypeId::fromBinary($this->id),
            regionId: RegionId::fromBinary($this->region_id),
            name: TranslatableString::fromArray($this->name ?? []),
            code: BalanceTypeCode::fromString($this->code),
            orderRewardPercent: OrderRewardPercent::fromInt($this->order_reward_percent ?? 0),
            withdrawRate: WithdrawRate::fromInt($this->withdraw_rate ?? 1),
            isActive: IsActive::fromBool($this->is_active),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
