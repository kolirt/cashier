<?php

declare(strict_types=1);

namespace App\Domain\Loyalty\Entities\BalanceType\Events;

use App\Domain\Loyalty\Entities\BalanceType\BalanceType;
use App\Shared\Events\Event;

final readonly class BalanceTypeWasCreated extends Event
{
    public function __construct(
        public BalanceType $balanceType,
    ) {
        parent::__construct();
    }
}
