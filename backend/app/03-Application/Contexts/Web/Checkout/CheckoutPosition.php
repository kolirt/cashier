<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Checkout;

final readonly class CheckoutPosition
{
    /**
     * @param  list<string>  $include
     * @param  list<string>  $exclude
     */
    public function __construct(
        public string $variationId,
        public int $quantity,
        public array $include = [],
        public array $exclude = [],
    ) {}
}
