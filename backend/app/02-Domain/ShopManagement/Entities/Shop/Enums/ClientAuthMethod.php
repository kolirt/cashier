<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Shop\Enums;

/**
 * Client-facing authorization methods a shop may enable for its storefront
 * accounts. A shop stores an arbitrary subset of these as flags.
 */
enum ClientAuthMethod: string
{
    case PhoneOtp = 'phone_otp';
    case EmailPassword = 'email_password';
    case Google = 'google';

    public function getValue(): string
    {
        return $this->value;
    }
}
