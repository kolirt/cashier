<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\CallCenter\CalcCart;

use App\Shared\DTOs\DtoResponse;

/**
 * The operator cart preview: per-line prices plus the settled money breakdown
 * (subtotal, the winning discount and its source, and the payable total). Does
 * not create an order.
 */
final readonly class CalcCartResponse extends DtoResponse
{
    /**
     * @param  list<array{variation_id: string, unit_price: int, quantity: int, total: int}>  $items
     */
    public function __construct(
        public array $items,
        public int $subtotal,
        public int $discount,
        public ?string $discountSource,
        public int $total,
    ) {}

    public function toArray(): array
    {
        return [
            'items' => $this->items,
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'discount_source' => $this->discountSource,
            'total' => $this->total,
        ];
    }
}
