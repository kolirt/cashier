<?php

declare(strict_types=1);

namespace App\Domain\Promo\Services\Results;

use App\Domain\Promo\Enums\DiscountSource;

/**
 * A parallel discount candidate: the total it would save and its per-position
 * trace. Candidates compete — the maximum wins (they never stack, except a
 * promocode explicitly flagged as stackable).
 */
final readonly class DiscountCandidate
{
    /**
     * @param  list<PositionDiscount>  $positions  Empty for order-level sources
     *                                             (manual discount, order promocode).
     */
    public function __construct(
        public DiscountSource $source,
        public ?string $sourceId,
        public int $total,
        public array $positions,
    ) {}
}
