<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Zone\Traits;

use DomainException;

trait ZoneGuards
{
    /**
     * A zone must carry a non-empty internal name; when a free-delivery
     * threshold is set it must not undercut the minimum order amount.
     */
    public function guard(): void
    {
        if ($this->name->getValue() === '') {
            throw new DomainException('Внутрішня назва зони не може бути порожньою.');
        }

        if (!is_null($this->freeDeliveryFrom) && $this->freeDeliveryFrom->getValue() < $this->minOrderAmount->getValue()) {
            throw new DomainException('Поріг безкоштовної доставки не може бути меншим за мінімальну суму замовлення.');
        }
    }
}
