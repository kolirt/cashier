<?php

declare(strict_types=1);

namespace App\Domain\Audit\Entities\DomainEventLog;

use App\Domain\Audit\Entities\DomainEventLog\ValueObjects\DomainEventLogId;
use App\Domain\Audit\Entities\DomainEventLog\ValueObjects\EventName;
use App\Domain\Audit\Entities\DomainEventLog\ValueObjects\SubjectId;
use App\Domain\Audit\Entities\DomainEventLog\ValueObjects\SubjectType;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

final class DomainEventLog extends Entity
{
    public function __construct(
        protected DomainEventLogId $id,
        protected EventName $eventName,
        protected SubjectType $subjectType,
        protected SubjectId $subjectId,
        protected ?array $previousSnapshot,
        protected ?array $currentSnapshot,
        protected array $payload,
        protected DateTimeImmutable $occurredAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($createdAt, $createdAt);
    }

    public static function create(
        EventName $eventName,
        SubjectType $subjectType,
        SubjectId $subjectId,
        ?array $previousSnapshot,
        ?array $currentSnapshot,
        array $payload,
        DateTimeImmutable $occurredAt,
    ): self {
        $entity = new self(
            id: DomainEventLogId::generate(),
            eventName: $eventName,
            subjectType: $subjectType,
            subjectId: $subjectId,
            previousSnapshot: $previousSnapshot,
            currentSnapshot: $currentSnapshot,
            payload: $payload,
            occurredAt: $occurredAt,
            createdAt: new DateTimeImmutable,
        );

        $entity->markAsCreated();

        return $entity;
    }

    public function toSnapshot(): array
    {
        return [
            'id' => $this->id->getValueAsString(),
            'eventName' => $this->eventName->getValue(),
            'subjectType' => $this->subjectType->getValue(),
            'subjectId' => $this->subjectId->getValueAsString(),
            'previousSnapshot' => $this->previousSnapshot,
            'currentSnapshot' => $this->currentSnapshot,
            'payload' => $this->payload,
            'occurredAt' => $this->occurredAt->format('c'),
            'createdAt' => $this->getCreatedAt()->format('c'),
        ];
    }

    protected function changeable(): array
    {
        return [];
    }
}
