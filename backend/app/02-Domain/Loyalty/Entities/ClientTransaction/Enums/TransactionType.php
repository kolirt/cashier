<?php

declare(strict_types=1);

namespace App\Domain\Loyalty\Entities\ClientTransaction\Enums;

enum TransactionType: string
{
    case OrderReward = 'order_reward';
    case ManualCredit = 'manual_credit';
    case ManualDebit = 'manual_debit';
    case CheckoutWithdraw = 'checkout_withdraw';
    case Adjustment = 'adjustment';

    public function getValue(): string
    {
        return $this->value;
    }
}
