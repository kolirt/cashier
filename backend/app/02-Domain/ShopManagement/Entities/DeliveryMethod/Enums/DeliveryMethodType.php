<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\DeliveryMethod\Enums;

enum DeliveryMethodType: string
{
    case Courier = 'courier';
    case Pickup = 'pickup';

    public function getValue(): string
    {
        return $this->value;
    }
}
