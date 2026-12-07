<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Promo\Entities\Promotion\Promotion;
use App\Domain\Promo\Entities\Promotion\ValueObjects\PromotionId;
use App\Domain\Promo\ValueObjects\GroupKey;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\Promo\ValueObjects\NthNumber;
use App\Domain\Promo\ValueObjects\Percent;
use App\Domain\Promo\ValueObjects\PromotionSchedule;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class PromotionModel extends ModelWithUlid
{
    protected $table = 'promotions';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'region_id',
        'name',
        'nth',
        'percent',
        'schedule',
        'group_key',
        'is_active',
    ];

    protected $casts = [
        'name' => 'array',
        'nth' => 'integer',
        'percent' => 'integer',
        'schedule' => 'array',
        'is_active' => 'boolean',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): Promotion
    {
        $categoryIds = DB::table('promotion_category')
            ->where('promotion_id', $this->id)
            ->pluck('category_id')
            ->map(fn ($binary) => CategoryId::fromBinary($binary))
            ->all();

        return new Promotion(
            id: PromotionId::fromBinary($this->id),
            regionId: RegionId::fromBinary($this->region_id),
            name: TranslatableString::fromArray($this->name ?? []),
            nth: NthNumber::fromInt($this->nth),
            percent: Percent::fromInt($this->percent),
            categoryIds: $categoryIds,
            schedule: PromotionSchedule::fromOptionalArray($this->schedule),
            groupKey: GroupKey::fromOptionalString($this->group_key),
            isActive: IsActive::fromBool($this->is_active),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
