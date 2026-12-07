<?php

declare(strict_types=1);

namespace App\Domain\Promo\Services\Results;

/**
 * The outcome of a cart discount calculation: the winning candidate (auto or
 * manual), the separately-sourced promocode candidate (when applied), the
 * free-delivery flag, and the merged per-position trace.
 */
final readonly class DiscountCalculationResult
{
    public function __construct(
        public ?DiscountCandidate $winner,
        public ?DiscountCandidate $promocode,
        public bool $freeDelivery,
        public int $cartTotal,
        public int $totalDiscount,
        public int $payable,
    ) {}

    /**
     * The merged per-position trace across every applied candidate.
     *
     * @return list<PositionDiscount>
     */
    public function positions(): array
    {
        return array_merge(
            is_null($this->winner) ? [] : $this->winner->positions,
            is_null($this->promocode) ? [] : $this->promocode->positions,
        );
    }
}
