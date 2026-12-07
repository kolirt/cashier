<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Promocode\Traits;

use App\Domain\Promo\Entities\Promocode\Enums\PromocodeType;
use DomainException;

trait PromocodeGuards
{
    /**
     * Discounting types carry exactly one of percent/amount; free delivery
     * carries neither. A dated window must be ordered.
     */
    public function guard(): void
    {
        if ($this->type === PromocodeType::FreeDelivery) {
            if (!is_null($this->percent) || !is_null($this->amount)) {
                throw new DomainException('Промокод безкоштовної доставки не може мати відсоток або суму знижки.');
            }
        } elseif (is_null($this->percent) === is_null($this->amount)) {
            throw new DomainException('Промокод має містити або відсоток, або суму знижки (щось одне).');
        }

        if (!is_null($this->startedAt) && !is_null($this->expiredAt) && $this->startedAt >= $this->expiredAt) {
            throw new DomainException('Початок дії промокода має бути раніше за його завершення.');
        }
    }
}
