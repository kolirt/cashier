<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\Promo\Entities\Discount\Discount;
use App\Domain\Promo\Entities\Discount\ValueObjects\DiscountId;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\Promo\ValueObjects\Quantity;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use DateTimeImmutable;

class DiscountModel extends ModelWithUlid
{
    protected $table = 'discounts';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'region_id',
        'product_variation_id',
        'price',
        'start_at',
        'end_at',
        'quantity',
        'is_active',
    ];

    protected $casts = [
        'price' => 'integer',
        'start_at' => 'immutable_datetime',
        'end_at' => 'immutable_datetime',
        'quantity' => 'integer',
        'is_active' => 'boolean',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): Discount
    {
        return new Discount(
            id: DiscountId::fromBinary($this->id),
            regionId: RegionId::fromBinary($this->region_id),
            productVariationId: ProductVariationId::fromBinary($this->product_variation_id),
            price: Cents::fromInt($this->price),
            startAt: is_null($this->start_at) ? null : DateTimeImmutable::createFromInterface($this->start_at),
            endAt: is_null($this->end_at) ? null : DateTimeImmutable::createFromInterface($this->end_at),
            quantity: Quantity::optionalFromInt($this->quantity),
            isActive: IsActive::fromBool($this->is_active),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
