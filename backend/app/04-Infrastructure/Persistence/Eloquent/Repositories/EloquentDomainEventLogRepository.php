<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\DomainEventLog\DomainEventLogRepositoryInterface;
use App\Domain\Audit\Entities\DomainEventLog\DomainEventLog;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\DomainEventLogModel;

final class EloquentDomainEventLogRepository extends EloquentRepository implements DomainEventLogRepositoryInterface
{
    public function save(DomainEventLog $entity): void
    {
        if ($entity->isCreated()) {
            DomainEventLogModel::query()->create([
                'id' => $entity->getId()->getValueAsBinary(),
                'event_name' => $entity->getEventName()->getValue(),
                'subject_type' => $entity->getSubjectType()->getValue(),
                'subject_id' => $entity->getSubjectId()->getValueAsBinary(),
                'previous_snapshot' => $entity->getPreviousSnapshot(),
                'current_snapshot' => $entity->getCurrentSnapshot(),
                'payload' => $entity->getPayload(),
                'occurred_at' => $entity->getOccurredAt(),
                'created_at' => $entity->getCreatedAt(),
            ]);
        }

        $entity->markAsPersisted();
    }

    protected function model(): string
    {
        return DomainEventLogModel::class;
    }
}
