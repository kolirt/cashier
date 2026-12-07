<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Catalog\Entities\Ingredient\Ingredient;
use App\Domain\Catalog\Entities\Ingredient\ValueObjects\IngredientId;
use App\Domain\Catalog\ValueObjects\ExternalCodes;
use App\Domain\Catalog\ValueObjects\FrontpadId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;

class IngredientModel extends ModelWithUlid
{
    protected $table = 'ingredients';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'region_id',
        'frontpad_id',
        'external_codes',
        'name',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'frontpad_id' => 'integer',
        'external_codes' => 'array',
        'name' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): Ingredient
    {
        return new Ingredient(
            id: IngredientId::fromBinary($this->id),
            regionId: RegionId::fromBinary($this->region_id),
            frontpadId: FrontpadId::optionalFromInt($this->frontpad_id),
            externalCodes: ExternalCodes::fromOptionalArray($this->external_codes),
            name: TranslatableString::fromArray($this->name ?? []),
            isActive: IsActive::fromBool($this->is_active),
            sortOrder: SortOrder::fromInt($this->sort_order ?? 0),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
