<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\ShopManagement\Entities\DeliveryMethod\DeliveryMethod;
use App\Domain\ShopManagement\Entities\DeliveryMethod\Enums\DeliveryMethodType;
use App\Domain\ShopManagement\Entities\DeliveryMethod\ValueObjects\DeliveryMethodId;
use App\Domain\ShopManagement\Entities\DeliveryMethod\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;

class DeliveryMethodModel extends ModelWithUlid
{
    protected $table = 'delivery_methods';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'region_id',
        'name',
        'type',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'name' => 'array',
        'type' => DeliveryMethodType::class,
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): DeliveryMethod
    {
        return new DeliveryMethod(
            id: DeliveryMethodId::fromBinary($this->id),
            regionId: RegionId::fromBinary($this->region_id),
            name: TranslatableString::fromArray($this->name ?? []),
            type: $this->type,
            isActive: IsActive::fromBool($this->is_active),
            sortOrder: SortOrder::fromInt($this->sort_order ?? 0),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
