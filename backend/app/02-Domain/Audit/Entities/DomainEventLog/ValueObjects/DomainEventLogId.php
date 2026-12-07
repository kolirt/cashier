<?php

declare(strict_types=1);

namespace App\Domain\Audit\Entities\DomainEventLog\ValueObjects;

use App\Shared\ValueObjects\Ulid;

final readonly class DomainEventLogId extends Ulid {}
