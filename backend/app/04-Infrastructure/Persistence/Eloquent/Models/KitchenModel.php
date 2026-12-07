<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\ShopManagement\Entities\Kitchen\Kitchen;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\Address;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\Coordinates;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\FrontpadId;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\GlovoStoreId;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenName;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use DateTimeImmutable;

class KitchenModel extends ModelWithUlid
{
    protected $table = 'kitchens';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'region_id',
        'name',
        'frontpad_affiliate',
        'frontpad_point',
        'glovo_store_id',
        'address',
        'lat',
        'lon',
        'is_active',
    ];

    protected $casts = [
        'frontpad_affiliate' => 'integer',
        'frontpad_point' => 'integer',
        'lat' => 'float',
        'lon' => 'float',
        'is_active' => 'boolean',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): Kitchen
    {
        return new Kitchen(
            id: KitchenId::fromBinary($this->id),
            regionId: RegionId::fromBinary($this->region_id),
            name: KitchenName::fromString($this->name),
            frontpadAffiliate: FrontpadId::optionalFromInt($this->frontpad_affiliate),
            frontpadPoint: FrontpadId::optionalFromInt($this->frontpad_point),
            glovoStoreId: GlovoStoreId::fromOptionalString($this->glovo_store_id),
            address: Address::fromOptionalString($this->address),
            coordinates: !is_null($this->lat) && !is_null($this->lon)
                ? Coordinates::fromFloats($this->lat, $this->lon)
                : null,
            isActive: IsActive::fromBool($this->is_active),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
