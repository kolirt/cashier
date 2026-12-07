<?php

declare(strict_types=1);

namespace App\Domain\Promo\Services;

use App\Domain\Promo\Entities\Discount\Discount;
use App\Domain\Promo\Entities\Promocode\Enums\PromocodeType;
use App\Domain\Promo\Entities\Promocode\Promocode;
use App\Domain\Promo\Entities\Promotion\Promotion;
use App\Domain\Promo\Enums\DiscountSource;
use App\Domain\Promo\Services\Cart\Cart;
use App\Domain\Promo\Services\Cart\CartItem;
use App\Domain\Promo\Services\Results\DiscountCalculationResult;
use App\Domain\Promo\Services\Results\DiscountCandidate;
use App\Domain\Promo\Services\Results\PositionDiscount;
use App\Domain\Promo\ValueObjects\ManualDiscount;
use DateTimeImmutable;

/**
 * The cart discount engine (port of the legacy CRM calculation model):
 * parallel candidates are computed and the MAXIMUM wins — they never stack.
 * A manual operator discount disables all automatic candidates. A promocode
 * is a separate source: it stacks with the winner only when its
 * `can_used_with_promotions` flag is set, otherwise it competes as one more
 * candidate. Every applied kopiyka is traced back to its source per position.
 */
final readonly class DiscountCalculator
{
    /**
     * @param  list<Promotion>  $promotions  Active promotions of the cart's region.
     * @param  list<Discount>  $discounts  Fixed-price discounts of the region.
     */
    public function calculate(
        Cart $cart,
        array $promotions,
        array $discounts,
        ?Promocode $promocode,
        ?ManualDiscount $manual,
        DateTimeImmutable $now,
    ): DiscountCalculationResult {
        $cartTotal = $cart->total();

        // A manual operator discount disables the automatic machinery.
        $winner = is_null($manual)
            ? $this->bestAutomaticCandidate($cart, $promotions, $discounts, $now)
            : $this->manualCandidate($manual, $cartTotal);

        $promocodeCandidate = null;
        $freeDelivery = false;

        if (!is_null($promocode) && $this->promocodeApplies($promocode, $cartTotal, $now)) {
            if ($promocode->getType() === PromocodeType::FreeDelivery) {
                $freeDelivery = true;
            } else {
                $candidate = $this->promocodeCandidate($promocode, $cart, $cartTotal);

                if (!is_null($candidate)) {
                    if ($promocode->getCanUsedWithPromotions()->getValue()) {
                        // Stackable: applies alongside the winning candidate.
                        $promocodeCandidate = $candidate;
                    } elseif (is_null($winner) || $candidate->total > $winner->total) {
                        // Not stackable: competes as one more candidate.
                        $winner = $candidate;
                    }
                }
            }
        }

        $totalDiscount = min(
            $cartTotal,
            (is_null($winner) ? 0 : $winner->total) + (is_null($promocodeCandidate) ? 0 : $promocodeCandidate->total),
        );

        return new DiscountCalculationResult(
            winner: $winner,
            promocode: $promocodeCandidate,
            freeDelivery: $freeDelivery,
            cartTotal: $cartTotal,
            totalDiscount: $totalDiscount,
            payable: $cartTotal - $totalDiscount,
        );
    }

    /**
     * Parallel automatic candidates: promotion groups + the fixed-price pool.
     * The maximum total wins; ties go to the first computed.
     *
     * @param  list<Promotion>  $promotions
     * @param  list<Discount>  $discounts
     */
    private function bestAutomaticCandidate(
        Cart $cart,
        array $promotions,
        array $discounts,
        DateTimeImmutable $now,
    ): ?DiscountCandidate {
        $candidates = [
            ...$this->promotionCandidates($cart, $promotions, $now),
            ...$this->fixedPriceCandidates($cart, $discounts, $now),
        ];

        $best = null;

        foreach ($candidates as $candidate) {
            if ($candidate->total > 0 && (is_null($best) || $candidate->total > $best->total)) {
                $best = $candidate;
            }
        }

        return $best;
    }

    /**
     * One candidate per promotion group: promotions sharing a group key are
     * summed into a single competing candidate (the Yakuza case); ungrouped
     * promotions each compete on their own.
     *
     * @param  list<Promotion>  $promotions
     * @return list<DiscountCandidate>
     */
    private function promotionCandidates(Cart $cart, array $promotions, DateTimeImmutable $now): array
    {
        $groups = [];

        foreach ($promotions as $promotion) {
            if (!$promotion->isApplicableAt($now)) {
                continue;
            }

            $key = is_null($promotion->getGroupKey())
                ? 'promotion:'.$promotion->getId()->getValueAsString()
                : 'group:'.$promotion->getGroupKey()->getValue();

            $groups[$key][] = $promotion;
        }

        $candidates = [];

        foreach ($groups as $key => $groupPromotions) {
            $total = 0;
            $positions = [];

            foreach ($groupPromotions as $promotion) {
                foreach ($this->everyNthPositions($cart, $promotion) as $position) {
                    $total += $position->amount;
                    $positions[] = $position;
                }
            }

            $candidates[] = new DiscountCandidate(
                source: DiscountSource::Promotion,
                sourceId: explode(':', $key, 2)[1],
                total: $total,
                positions: $positions,
            );
        }

        return $candidates;
    }

    /**
     * "Every Nth item gets X% off": expand the eligible positions into units,
     * sort by unit price descending, discount every Nth unit — so the cheapest
     * of each complete group is the one discounted.
     *
     * @return list<PositionDiscount>
     */
    private function everyNthPositions(Cart $cart, Promotion $promotion): array
    {
        $categoryIds = array_map(
            static fn ($id) => $id->getValueAsString(),
            $promotion->getCategoryIds(),
        );

        /** @var list<array{item: CartItem, price: int}> $units */
        $units = [];

        foreach ($cart->items as $item) {
            if ($categoryIds !== []) {
                $itemCategory = $item->categoryId?->getValueAsString();

                if (is_null($itemCategory) || !in_array($itemCategory, $categoryIds, true)) {
                    continue;
                }
            }

            for ($i = 0; $i < $item->quantity->getValue(); $i++) {
                $units[] = ['item' => $item, 'price' => $item->unitPrice->getValue()];
            }
        }

        usort($units, static fn (array $a, array $b) => $b['price'] <=> $a['price']);

        $nth = $promotion->getNth()->getValue();
        $percent = $promotion->getPercent()->getValue();

        /** @var array<string, array{item: CartItem, units: int, amount: int}> $byVariation */
        $byVariation = [];

        foreach ($units as $index => $unit) {
            if (($index + 1) % $nth !== 0) {
                continue;
            }

            $variation = $unit['item']->variationId->getValueAsString();
            $byVariation[$variation] ??= ['item' => $unit['item'], 'units' => 0, 'amount' => 0];
            $byVariation[$variation]['units']++;
            $byVariation[$variation]['amount'] += intdiv($unit['price'] * $percent, 100);
        }

        return array_values(array_map(
            static fn (array $entry) => new PositionDiscount(
                variationId: $entry['item']->variationId,
                units: $entry['units'],
                amount: $entry['amount'],
                source: DiscountSource::Promotion,
                sourceId: $promotion->getId()->getValueAsString(),
            ),
            $byVariation,
        ));
    }

    /**
     * The fixed promotional prices form one competing candidate: every active
     * discount saves (unit price - promo price) on up to `quantity` units.
     *
     * @param  list<Discount>  $discounts
     * @return list<DiscountCandidate>
     */
    private function fixedPriceCandidates(Cart $cart, array $discounts, DateTimeImmutable $now): array
    {
        /** @var array<string, Discount> $byVariation */
        $byVariation = [];

        foreach ($discounts as $discount) {
            if ($discount->isApplicableAt($now)) {
                $byVariation[$discount->getProductVariationId()->getValueAsString()] ??= $discount;
            }
        }

        if ($byVariation === []) {
            return [];
        }

        $total = 0;
        $positions = [];

        foreach ($cart->items as $item) {
            $discount = $byVariation[$item->variationId->getValueAsString()] ?? null;

            if (is_null($discount)) {
                continue;
            }

            $perUnit = max(0, $item->unitPrice->getValue() - $discount->getPrice()->getValue());

            if ($perUnit === 0) {
                continue;
            }

            $units = min(
                $item->quantity->getValue(),
                $discount->getQuantity()?->getValue() ?? $item->quantity->getValue(),
            );

            $total += $perUnit * $units;
            $positions[] = new PositionDiscount(
                variationId: $item->variationId,
                units: $units,
                amount: $perUnit * $units,
                source: DiscountSource::FixedPrice,
                sourceId: $discount->getId()->getValueAsString(),
            );
        }

        if ($total === 0) {
            return [];
        }

        return [new DiscountCandidate(
            source: DiscountSource::FixedPrice,
            sourceId: null,
            total: $total,
            positions: $positions,
        )];
    }

    private function manualCandidate(ManualDiscount $manual, int $cartTotal): DiscountCandidate
    {
        $total = $manual->getType()->isPercent()
            ? intdiv($cartTotal * $manual->getPercent()->getValue(), 100)
            : min($cartTotal, $manual->getAmount()->getValue());

        return new DiscountCandidate(
            source: DiscountSource::Manual,
            sourceId: $manual->getType()->getValue(),
            total: $total,
            positions: [],
        );
    }

    /**
     * Window/activity/limit and minimum-order-amount checks. Client-bound
     * rules (single use per client, personal lists, first order only) belong
     * to checkout where the client context exists.
     */
    private function promocodeApplies(Promocode $promocode, int $cartTotal, DateTimeImmutable $now): bool
    {
        if (!$promocode->isRedeemableAt($now)) {
            return false;
        }

        $minOrderAmount = $promocode->getMinOrderAmount();

        return is_null($minOrderAmount) || $cartTotal >= $minOrderAmount->getValue();
    }

    private function promocodeCandidate(Promocode $promocode, Cart $cart, int $cartTotal): ?DiscountCandidate
    {
        [$total, $positions] = match ($promocode->getType()) {
            PromocodeType::OrderDiscount => [$this->valueOf($promocode, $cartTotal), []],
            PromocodeType::ProductDiscount => $this->scopedPromocodeDiscount(
                $promocode,
                $cart,
                static fn (CartItem $item) => !is_null($item->productId) && in_array(
                    $item->productId->getValueAsString(),
                    array_map(static fn ($id) => $id->getValueAsString(), $promocode->getProductIds()),
                    true,
                ),
            ),
            PromocodeType::CategoryDiscount => $this->scopedPromocodeDiscount(
                $promocode,
                $cart,
                static fn (CartItem $item) => !is_null($item->categoryId) && in_array(
                    $item->categoryId->getValueAsString(),
                    array_map(static fn ($id) => $id->getValueAsString(), $promocode->getCategoryIds()),
                    true,
                ),
            ),
            PromocodeType::FreeDelivery => [0, []],
        };

        $maxDiscount = $promocode->getMaxDiscount();

        if (!is_null($maxDiscount) && $total > $maxDiscount->getValue()) {
            $total = $maxDiscount->getValue();
        }

        if ($total === 0) {
            return null;
        }

        return new DiscountCandidate(
            source: DiscountSource::Promocode,
            sourceId: $promocode->getCode()->getValue(),
            total: min($total, $cartTotal),
            positions: $positions,
        );
    }

    /**
     * A product-/category-scoped promocode: percent applies per matching
     * unit, a fixed amount is capped by the matching subtotal.
     *
     * @param  callable(CartItem): bool  $matches
     * @return array{0: int, 1: list<PositionDiscount>}
     */
    private function scopedPromocodeDiscount(Promocode $promocode, Cart $cart, callable $matches): array
    {
        $matchingTotal = 0;

        /** @var list<CartItem> $matchingItems */
        $matchingItems = [];

        foreach ($cart->items as $item) {
            if ($matches($item)) {
                $matchingItems[] = $item;
                $matchingTotal += $item->total();
            }
        }

        if ($matchingTotal === 0) {
            return [0, []];
        }

        $percent = $promocode->getPercent();

        if (!is_null($percent)) {
            $positions = [];
            $total = 0;

            foreach ($matchingItems as $item) {
                $amount = intdiv($item->total() * $percent->getValue(), 100);
                $total += $amount;
                $positions[] = new PositionDiscount(
                    variationId: $item->variationId,
                    units: $item->quantity->getValue(),
                    amount: $amount,
                    source: DiscountSource::Promocode,
                    sourceId: $promocode->getCode()->getValue(),
                );
            }

            return [$total, $positions];
        }

        return [min($promocode->getAmount()->getValue(), $matchingTotal), []];
    }

    private function valueOf(Promocode $promocode, int $base): int
    {
        $percent = $promocode->getPercent();

        if (!is_null($percent)) {
            return intdiv($base * $percent->getValue(), 100);
        }

        return min($promocode->getAmount()->getValue(), $base);
    }
}
