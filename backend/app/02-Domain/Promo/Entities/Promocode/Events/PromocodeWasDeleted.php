<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Promocode\Events;

use App\Domain\Promo\Entities\Promocode\ValueObjects\PromocodeId;
use App\Shared\Events\Event;

final readonly class PromocodeWasDeleted extends Event
{
    public function __construct(
        public PromocodeId $promocodeId,
    ) {
        parent::__construct();
    }
}
