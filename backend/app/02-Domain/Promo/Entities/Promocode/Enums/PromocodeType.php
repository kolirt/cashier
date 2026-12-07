<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Promocode\Enums;

enum PromocodeType: string
{
    case FreeDelivery = 'free_delivery';
    case OrderDiscount = 'order_discount';
    case ProductDiscount = 'product_discount';
    case CategoryDiscount = 'category_discount';

    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Only discounting types require a percent/amount value; free delivery
     * carries no monetary value of its own.
     */
    public function requiresValue(): bool
    {
        return $this !== self::FreeDelivery;
    }
}
