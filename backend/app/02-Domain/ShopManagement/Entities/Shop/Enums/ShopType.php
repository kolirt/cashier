<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Shop\Enums;

enum ShopType: string
{
    case Web = 'web';
    case Glovo = 'glovo';

    public function getValue(): string
    {
        return $this->value;
    }
}
