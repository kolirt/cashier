<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Entities\Order;

use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\Ordering\Entities\Order\Enums\OrderDiscountSource;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderProductId;
use App\Domain\Ordering\ValueObjects\Cents;

/**
 * A single line of an order — a snapshot of a purchased variation with its name
 * and unit price frozen at checkout, plus the traced discount attributed to the
 * line (amount + source, mirroring the promo engine's per-position trace).
 */
final readonly class OrderProduct
{
    public function __construct(
        public OrderProductId $id,
        public ProductVariationId $productVariationId,
        public ?ProductId $productId,
        public string $name,
        public Cents $unitPrice,
        public int $quantity,
        public Cents $total,
        public Cents $discountAmount,
        public OrderDiscountSource $discountSource,
        public ?string $discountSourceId,
    ) {}

    public static function create(
        ProductVariationId $productVariationId,
        ?ProductId $productId,
        string $name,
        Cents $unitPrice,
        int $quantity,
        Cents $total,
        Cents $discountAmount,
        OrderDiscountSource $discountSource,
        ?string $discountSourceId,
    ): self {
        return new self(
            id: OrderProductId::generate(),
            productVariationId: $productVariationId,
            productId: $productId,
            name: $name,
            unitPrice: $unitPrice,
            quantity: $quantity,
            total: $total,
            discountAmount: $discountAmount,
            discountSource: $discountSource,
            discountSourceId: $discountSourceId,
        );
    }
}
