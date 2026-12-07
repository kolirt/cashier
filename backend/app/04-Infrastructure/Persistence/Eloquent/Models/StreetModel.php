<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\ShopManagement\Entities\City\ValueObjects\CityId;
use App\Domain\ShopManagement\Entities\Street\Street;
use App\Domain\ShopManagement\Entities\Street\ValueObjects\StreetId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;

class StreetModel extends ModelWithUlid
{
    protected $table = 'streets';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'city_id',
        'name',
        'is_active',
    ];

    protected $casts = [
        'name' => 'array',
        'is_active' => 'boolean',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): Street
    {
        return new Street(
            id: StreetId::fromBinary($this->id),
            cityId: CityId::fromBinary($this->city_id),
            name: TranslatableString::fromArray($this->name ?? []),
            isActive: IsActive::fromBool($this->is_active),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
