<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Entities\Order\Enums;

enum PaymentStatus: string
{
    case Processing = 'processing';
    case Success = 'success';
    case Error = 'error';

    public function getValue(): string
    {
        return $this->value;
    }
}
