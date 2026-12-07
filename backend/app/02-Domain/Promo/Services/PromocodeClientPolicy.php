<?php

declare(strict_types=1);

namespace App\Domain\Promo\Services;

use App\Domain\Promo\Entities\Promocode\Promocode;

/**
 * The client-bound promocode rules the {@see DiscountCalculator} deliberately
 * does not evaluate (it has no client context): single-use-per-client,
 * personal codes, and first-order-only. Checkout gathers the facts (is the
 * buyer authenticated, how many prior orders, has this code been used before)
 * and asks this policy whether the code may still be applied.
 */
final class PromocodeClientPolicy
{
    /**
     * Any client-bound flag requires an authenticated client — a guest can
     * never satisfy them.
     */
    public function requiresClient(Promocode $promocode): bool
    {
        return $promocode->getIsPersonal()->getValue()
            || $promocode->getFirstOrderOnly()->getValue()
            || $promocode->getIsUsedOnce()->getValue();
    }

    public function isUsableBy(
        Promocode $promocode,
        bool $authenticated,
        int $priorOrders,
        bool $usedThisCode,
    ): bool {
        if ($this->requiresClient($promocode) && !$authenticated) {
            return false;
        }

        if ($promocode->getFirstOrderOnly()->getValue() && $priorOrders > 0) {
            return false;
        }

        if ($promocode->getIsUsedOnce()->getValue() && $usedThisCode) {
            return false;
        }

        return true;
    }
}
