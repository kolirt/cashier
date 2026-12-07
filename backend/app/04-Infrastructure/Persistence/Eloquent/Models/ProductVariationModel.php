<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Catalog\Entities\ProductVariation\ProductVariation;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\Catalog\ValueObjects\Cents;
use App\Domain\Catalog\ValueObjects\ExternalCodes;
use App\Domain\Catalog\ValueObjects\FrontpadId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\Quantity;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\Catalog\ValueObjects\Weight;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use DateTimeImmutable;

class ProductVariationModel extends ModelWithUlid
{
    protected $table = 'product_variations';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'product_id',
        'frontpad_id',
        'external_codes',
        'price',
        'weight',
        'quantity',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'frontpad_id' => 'integer',
        'external_codes' => 'array',
        'price' => 'integer',
        'weight' => 'integer',
        'quantity' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): ProductVariation
    {
        return new ProductVariation(
            id: ProductVariationId::fromBinary($this->id),
            productId: ProductId::fromBinary($this->product_id),
            frontpadId: FrontpadId::optionalFromInt($this->frontpad_id),
            externalCodes: ExternalCodes::fromOptionalArray($this->external_codes),
            price: Cents::fromInt($this->price),
            weight: Weight::optionalFromInt($this->weight),
            quantity: Quantity::optionalFromInt($this->quantity),
            isActive: IsActive::fromBool($this->is_active),
            sortOrder: SortOrder::fromInt($this->sort_order ?? 0),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
