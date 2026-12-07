<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Entities\Order\Enums;

enum DeliveryType: string
{
    case Now = 'now';
    case Preorder = 'preorder';

    public function getValue(): string
    {
        return $this->value;
    }
}
