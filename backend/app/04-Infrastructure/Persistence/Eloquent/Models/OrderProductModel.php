<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\Ordering\Entities\Order\Enums\OrderDiscountSource;
use App\Domain\Ordering\Entities\Order\OrderProduct;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderProductId;
use App\Domain\Ordering\ValueObjects\Cents;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;

class OrderProductModel extends ModelWithUlid
{
    protected $table = 'order_products';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'order_id',
        'product_variation_id',
        'product_id',
        'name',
        'unit_price',
        'quantity',
        'total',
        'discount_amount',
        'discount_source',
        'discount_source_id',
    ];

    protected $casts = [
        'unit_price' => 'integer',
        'quantity' => 'integer',
        'total' => 'integer',
        'discount_amount' => 'integer',
        'discount_source' => OrderDiscountSource::class,
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): OrderProduct
    {
        return new OrderProduct(
            id: OrderProductId::fromBinary($this->id),
            productVariationId: ProductVariationId::fromBinary($this->product_variation_id),
            productId: is_null($this->product_id) ? null : ProductId::fromBinary($this->product_id),
            name: $this->name,
            unitPrice: Cents::fromInt($this->unit_price),
            quantity: $this->quantity,
            total: Cents::fromInt($this->total),
            discountAmount: Cents::fromInt($this->discount_amount),
            discountSource: $this->discount_source,
            discountSourceId: $this->discount_source_id,
        );
    }
}
