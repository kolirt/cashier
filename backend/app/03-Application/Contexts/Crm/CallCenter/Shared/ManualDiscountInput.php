<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\CallCenter\Shared;

/**
 * The operator manual-discount request, as one of three mutually-exclusive
 * kinds: `sale` (order percent), `personalSale` (personal percent) or
 * `amount` (fixed order amount in cents). `reason` is the operator's mandatory
 * justification when placing an order (optional for a preview).
 */
final readonly class ManualDiscountInput
{
    public function __construct(
        public ?int $sale = null,
        public ?int $personalSale = null,
        public ?int $amount = null,
        public ?string $reason = null,
    ) {}

    public function isPresent(): bool
    {
        return !is_null($this->sale) || !is_null($this->personalSale) || !is_null($this->amount);
    }
}
