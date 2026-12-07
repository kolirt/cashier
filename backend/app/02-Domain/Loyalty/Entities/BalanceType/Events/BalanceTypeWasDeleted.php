<?php

declare(strict_types=1);

namespace App\Domain\Loyalty\Entities\BalanceType\Events;

use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeId;
use App\Shared\Events\Event;

final readonly class BalanceTypeWasDeleted extends Event
{
    public function __construct(
        public BalanceTypeId $balanceTypeId,
    ) {
        parent::__construct();
    }
}
