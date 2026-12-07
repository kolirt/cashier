<?php

declare(strict_types=1);

namespace App\Domain\Promo\Enums;

/**
 * Where a computed discount came from — carried by the per-position trace so
 * the checkout/CRM can explain every discounted kopiyka.
 */
enum DiscountSource: string
{
    case Promotion = 'promotion';
    case FixedPrice = 'fixed_price';
    case Promocode = 'promocode';
    case Manual = 'manual';

    public function getValue(): string
    {
        return $this->value;
    }
}
