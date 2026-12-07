<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Entities\Order\Enums;

enum OrderStatus: string
{
    case New = 'new';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function getValue(): string
    {
        return $this->value;
    }
}
