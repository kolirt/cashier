<?php

declare(strict_types=1);

namespace App\Domain\Aggregators\Entities\AggregatorIncomingOrder\ValueObjects;

use App\Shared\ValueObjects\Ulid;

readonly class AggregatorIncomingOrderId extends Ulid {}
