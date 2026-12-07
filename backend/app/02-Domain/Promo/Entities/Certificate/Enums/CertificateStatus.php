<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Certificate\Enums;

enum CertificateStatus: string
{
    case Active = 'active';
    case Redeemed = 'redeemed';
    case Disabled = 'disabled';

    public function getValue(): string
    {
        return $this->value;
    }
}
