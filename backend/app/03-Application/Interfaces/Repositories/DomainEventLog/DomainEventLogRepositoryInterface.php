<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\DomainEventLog;

use App\Domain\Audit\Entities\DomainEventLog\DomainEventLog;

interface DomainEventLogRepositoryInterface
{
    public function save(DomainEventLog $entity): void;
}
