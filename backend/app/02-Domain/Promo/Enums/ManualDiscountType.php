<?php

declare(strict_types=1);

namespace App\Domain\Promo\Enums;

/**
 * Operator manual discount kinds (from the legacy CRM): a personal percent
 * discount, an order percent discount, and a fixed order amount.
 */
enum ManualDiscountType: string
{
    case PersonalPercent = 'personal_percent';
    case Percent = 'percent';
    case Amount = 'amount';

    public function getValue(): string
    {
        return $this->value;
    }

    public function isPercent(): bool
    {
        return $this !== self::Amount;
    }
}
