<?php

declare(strict_types=1);

namespace App\Domain\Promo\Services\Cart;

use DomainException;

final readonly class Cart
{
    /**
     * @param  list<CartItem>  $items
     */
    public function __construct(
        public array $items,
    ) {
        foreach ($items as $item) {
            if (!$item instanceof CartItem) {
                throw new DomainException('Кошик може містити лише позиції CartItem.');
            }
        }
    }

    /**
     * @param  list<CartItem>  $items
     */
    public static function fromItems(array $items): self
    {
        return new self($items);
    }

    /**
     * The undiscounted cart total in cents.
     */
    public function total(): int
    {
        $total = 0;

        foreach ($this->items as $item) {
            $total += $item->total();
        }

        return $total;
    }
}
