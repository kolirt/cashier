<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\PaymentMethod\Traits;

use App\Domain\ShopManagement\Entities\PaymentMethod\Enums\PaymentMethodType;
use DomainException;

trait PaymentMethodGuards
{
    /**
     * A payment method must carry at least one localized name, and the
     * WayForPay merchant config must be present exactly when the type is
     * `wayforpay`.
     */
    public function guard(): void
    {
        if ($this->name->isEmpty()) {
            throw new DomainException('Назва методу оплати повинна містити хоча б одну локаль.');
        }

        if ($this->type === PaymentMethodType::Wayforpay && is_null($this->wayforpayConfig)) {
            throw new DomainException('Метод оплати WayForPay потребує налаштувань merchant.');
        }

        if ($this->type !== PaymentMethodType::Wayforpay && !is_null($this->wayforpayConfig)) {
            throw new DomainException('Налаштування WayForPay доступні лише для типу wayforpay.');
        }
    }
}
