<?php

declare(strict_types=1);

namespace App\Infrastructure\Jobs\Audit;

use App\Application\Interfaces\Repositories\DomainEventLog\DomainEventLogRepositoryInterface;
use App\Domain\Audit\Entities\DomainEventLog\DomainEventLog;
use App\Domain\Audit\Entities\DomainEventLog\ValueObjects\EventName;
use App\Domain\Audit\Entities\DomainEventLog\ValueObjects\SubjectId;
use App\Domain\Audit\Entities\DomainEventLog\ValueObjects\SubjectType;
use App\Shared\Queue\QueueType;
use DateTimeImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class LogDomainEventJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $eventName,
        public readonly string $subjectType,
        public readonly string $subjectId,
        public readonly ?array $previousSnapshot,
        public readonly ?array $currentSnapshot,
        public readonly array $payload,
        public readonly string $occurredAtIso,
    ) {}

    public function viaQueue(): string
    {
        return QueueType::Default->getValue();
    }

    public function handle(DomainEventLogRepositoryInterface $repository): void
    {
        // Не пишемо лог якщо сабджект не визначений (дефолти базового Event).
        if ($this->subjectType === '' || $this->subjectId === '') {
            return;
        }

        $entity = DomainEventLog::create(
            eventName: EventName::fromString($this->eventName),
            subjectType: SubjectType::fromString($this->subjectType),
            subjectId: SubjectId::fromString($this->subjectId),
            previousSnapshot: $this->previousSnapshot,
            currentSnapshot: $this->currentSnapshot,
            payload: $this->payload,
            occurredAt: new DateTimeImmutable($this->occurredAtIso),
        );

        $repository->save($entity);
    }
}
