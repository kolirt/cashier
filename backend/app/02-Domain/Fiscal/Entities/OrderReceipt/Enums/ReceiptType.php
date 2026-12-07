<?php

declare(strict_types=1);

namespace App\Domain\Fiscal\Entities\OrderReceipt\Enums;

enum ReceiptType: string
{
    case Sell = 'sell';
    case Return = 'return';

    public function getValue(): string
    {
        return $this->value;
    }

    public function isReturn(): bool
    {
        return $this === self::Return;
    }
}
