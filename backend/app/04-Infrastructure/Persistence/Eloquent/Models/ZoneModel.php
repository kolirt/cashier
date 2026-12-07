<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\Cents;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneColor;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneId;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneName;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZonePaths;
use App\Domain\ShopManagement\Entities\Zone\Zone;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use DateTimeImmutable;

class ZoneModel extends ModelWithUlid
{
    protected $table = 'zones';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'kitchen_id',
        'name',
        'color',
        'paths',
        'delivery_price',
        'min_order_amount',
        'free_delivery_from',
        'is_active',
    ];

    protected $casts = [
        'paths' => 'array',
        'delivery_price' => 'integer',
        'min_order_amount' => 'integer',
        'free_delivery_from' => 'integer',
        'is_active' => 'boolean',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): Zone
    {
        return new Zone(
            id: ZoneId::fromBinary($this->id),
            kitchenId: KitchenId::fromBinary($this->kitchen_id),
            name: ZoneName::fromString($this->name),
            color: ZoneColor::fromOptionalString($this->color),
            paths: ZonePaths::fromArray($this->paths ?? []),
            deliveryPrice: Cents::fromInt($this->delivery_price),
            minOrderAmount: Cents::fromInt($this->min_order_amount),
            freeDeliveryFrom: Cents::optionalFromInt($this->free_delivery_from),
            isActive: IsActive::fromBool($this->is_active),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
