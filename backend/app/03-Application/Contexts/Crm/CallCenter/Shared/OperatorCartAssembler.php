<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\CallCenter\Shared;

use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\Promo\Services\Cart\Cart;
use App\Domain\Promo\Services\Cart\CartItem;
use App\Domain\Promo\ValueObjects\Cents as PromoCents;
use App\Domain\Promo\ValueObjects\Quantity as PromoQuantity;
use App\Shared\Exceptions\EntityNotFoundException;
use Illuminate\Validation\ValidationException;

/**
 * Builds the operator cart from `[{variation_id, quantity}]` line items,
 * shared by the call-center preview (`cart/calc`) and order-placement use
 * cases so the two never diverge. Produces the promo-engine {@see Cart} plus a
 * parallel line trace carrying the display name / unit price for order lines.
 */
final readonly class OperatorCartAssembler
{
    public function __construct(
        private ProductVariationRepositoryInterface $variations,
        private ProductRepositoryInterface $products,
    ) {}

    /**
     * @param  list<array{variationId: string, quantity: int}>  $items
     * @return array{0: Cart, 1: list<array{variationId: ProductVariationId, productId: mixed, name: string, unitPrice: int, quantity: int}>}
     */
    public function assemble(array $items): array
    {
        if ($items === []) {
            throw ValidationException::withMessages(['items' => __('orders.empty_cart')]);
        }

        $cartItems = [];
        $lines = [];

        foreach ($items as $item) {
            $variation = $this->variations->find(ProductVariationId::fromString($item['variationId']));

            if (is_null($variation)) {
                throw EntityNotFoundException::create('ProductVariation', $item['variationId']);
            }

            if ($item['quantity'] < 1) {
                throw ValidationException::withMessages(['items' => __('orders.invalid_quantity')]);
            }

            $product = $this->products->find($variation->getProductId());
            $unitPrice = $variation->getPrice()->getValue();

            $cartItems[] = new CartItem(
                variationId: $variation->getId(),
                productId: $variation->getProductId(),
                categoryId: $product?->getCategoryId(),
                unitPrice: PromoCents::fromInt($unitPrice),
                quantity: PromoQuantity::fromInt($item['quantity']),
            );

            $lines[] = [
                'variationId' => $variation->getId(),
                'productId' => $variation->getProductId(),
                'name' => $product?->getName()->get('uk')
                    ?? ($product?->getName()->toArray()[array_key_first($product->getName()->toArray())] ?? ''),
                'unitPrice' => $unitPrice,
                'quantity' => $item['quantity'],
            ];
        }

        return [Cart::fromItems($cartItems), $lines];
    }
}
