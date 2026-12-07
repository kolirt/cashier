<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\ShopManagement\Entities\PaymentMethod\Enums\PaymentMethodType;
use App\Domain\ShopManagement\Entities\PaymentMethod\PaymentMethod;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\CheckboxPaymentType;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\PaymentMethodId;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\WayforpayConfig;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;

class PaymentMethodModel extends ModelWithUlid
{
    protected $table = 'payment_methods';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'region_id',
        'name',
        'type',
        'wayforpay_config',
        'checkbox_payment_type',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'name' => 'array',
        'type' => PaymentMethodType::class,
        'wayforpay_config' => 'encrypted:array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): PaymentMethod
    {
        return new PaymentMethod(
            id: PaymentMethodId::fromBinary($this->id),
            regionId: RegionId::fromBinary($this->region_id),
            name: TranslatableString::fromArray($this->name ?? []),
            type: $this->type,
            checkboxPaymentType: CheckboxPaymentType::fromString($this->checkbox_payment_type),
            wayforpayConfig: is_null($this->wayforpay_config) ? null : WayforpayConfig::fromArray($this->wayforpay_config),
            isActive: IsActive::fromBool($this->is_active),
            sortOrder: SortOrder::fromInt($this->sort_order ?? 0),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
