<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Entities\Order\ValueObjects;

use App\Shared\ValueObjects\Ulid;

readonly class OrderProductId extends Ulid {}
