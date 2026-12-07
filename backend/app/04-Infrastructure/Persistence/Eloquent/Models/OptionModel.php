<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Catalog\Entities\Option\Option;
use App\Domain\Catalog\Entities\Option\ValueObjects\OptionId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;

class OptionModel extends ModelWithUlid
{
    protected $table = 'options';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'region_id',
        'name',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'name' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): Option
    {
        return new Option(
            id: OptionId::fromBinary($this->id),
            regionId: RegionId::fromBinary($this->region_id),
            name: TranslatableString::fromArray($this->name ?? []),
            isActive: IsActive::fromBool($this->is_active),
            sortOrder: SortOrder::fromInt($this->sort_order ?? 0),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
