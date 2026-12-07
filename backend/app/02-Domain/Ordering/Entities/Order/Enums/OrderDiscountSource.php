<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Entities\Order\Enums;

use App\Domain\Promo\Enums\DiscountSource;

/**
 * Where a line's discount came from, snapshotted on the order line. Mirrors the
 * promo engine's {@see DiscountSource} plus a `none` case for undiscounted
 * lines.
 */
enum OrderDiscountSource: string
{
    case None = 'none';
    case Promotion = 'promotion';
    case FixedPrice = 'fixed_price';
    case Promocode = 'promocode';
    case Manual = 'manual';

    public static function fromPromo(DiscountSource $source): self
    {
        return self::from($source->getValue());
    }

    public function getValue(): string
    {
        return $this->value;
    }
}
