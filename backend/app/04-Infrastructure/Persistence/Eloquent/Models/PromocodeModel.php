<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Promo\Entities\Promocode\Enums\PromocodeType;
use App\Domain\Promo\Entities\Promocode\Promocode;
use App\Domain\Promo\Entities\Promocode\ValueObjects\PromocodeId;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\Flag;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\Promo\ValueObjects\Percent;
use App\Domain\Promo\ValueObjects\PromocodeCode;
use App\Domain\Promo\ValueObjects\UsageCount;
use App\Domain\Promo\ValueObjects\UsageLimit;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class PromocodeModel extends ModelWithUlid
{
    protected $table = 'promocodes';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'region_id',
        'code',
        'type',
        'percent',
        'amount',
        'can_used_with_promotions',
        'is_used_once',
        'is_personal',
        'first_order_only',
        'min_order_amount',
        'max_discount',
        'used',
        'usage_limit',
        'started_at',
        'expired_at',
        'is_active',
    ];

    protected $casts = [
        'type' => PromocodeType::class,
        'percent' => 'integer',
        'amount' => 'integer',
        'can_used_with_promotions' => 'boolean',
        'is_used_once' => 'boolean',
        'is_personal' => 'boolean',
        'first_order_only' => 'boolean',
        'min_order_amount' => 'integer',
        'max_discount' => 'integer',
        'used' => 'integer',
        'usage_limit' => 'integer',
        'started_at' => 'immutable_datetime',
        'expired_at' => 'immutable_datetime',
        'is_active' => 'boolean',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): Promocode
    {
        $productIds = DB::table('promocode_product')
            ->where('promocode_id', $this->id)
            ->pluck('product_id')
            ->map(fn ($binary) => ProductId::fromBinary($binary))
            ->all();

        $categoryIds = DB::table('promocode_category')
            ->where('promocode_id', $this->id)
            ->pluck('category_id')
            ->map(fn ($binary) => CategoryId::fromBinary($binary))
            ->all();

        return new Promocode(
            id: PromocodeId::fromBinary($this->id),
            regionId: RegionId::fromBinary($this->region_id),
            code: PromocodeCode::fromString($this->code),
            type: $this->type,
            percent: Percent::optionalFromInt($this->percent),
            amount: Cents::optionalFromInt($this->amount),
            canUsedWithPromotions: Flag::fromBool($this->can_used_with_promotions),
            isUsedOnce: Flag::fromBool($this->is_used_once),
            isPersonal: Flag::fromBool($this->is_personal),
            firstOrderOnly: Flag::fromBool($this->first_order_only),
            minOrderAmount: Cents::optionalFromInt($this->min_order_amount),
            maxDiscount: Cents::optionalFromInt($this->max_discount),
            used: UsageCount::fromInt($this->used),
            limit: UsageLimit::optionalFromInt($this->usage_limit),
            startedAt: is_null($this->started_at) ? null : DateTimeImmutable::createFromInterface($this->started_at),
            expiredAt: is_null($this->expired_at) ? null : DateTimeImmutable::createFromInterface($this->expired_at),
            productIds: $productIds,
            categoryIds: $categoryIds,
            isActive: IsActive::fromBool($this->is_active),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
