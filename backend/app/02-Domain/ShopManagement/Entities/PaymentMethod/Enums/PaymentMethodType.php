<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\PaymentMethod\Enums;

enum PaymentMethodType: string
{
    case Cash = 'cash';
    case CardOnSite = 'card_on_site';
    case Wayforpay = 'wayforpay';

    public function getValue(): string
    {
        return $this->value;
    }
}
