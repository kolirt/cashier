<?php

declare(strict_types=1);

namespace App\Domain\Loyalty\Entities\ClientTransaction\ValueObjects;

use App\Shared\ValueObjects\Ulid;

final readonly class ClientTransactionId extends Ulid {}
