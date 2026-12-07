<?php

declare(strict_types=1);

namespace App\Domain\Promo\Services\Cart;

use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\Quantity;

/**
 * A cart position as the discount engine sees it: a variation with its
 * product/category (for category- and product-scoped mechanics), the unit
 * price and the quantity.
 */
final readonly class CartItem
{
    public function __construct(
        public ProductVariationId $variationId,
        public ?ProductId $productId,
        public ?CategoryId $categoryId,
        public Cents $unitPrice,
        public Quantity $quantity,
    ) {}

    public function total(): int
    {
        return $this->unitPrice->getValue() * $this->quantity->getValue();
    }
}
