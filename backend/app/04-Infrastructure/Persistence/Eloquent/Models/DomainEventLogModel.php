<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Audit\Entities\DomainEventLog\DomainEventLog;
use App\Domain\Audit\Entities\DomainEventLog\ValueObjects\DomainEventLogId;
use App\Domain\Audit\Entities\DomainEventLog\ValueObjects\EventName;
use App\Domain\Audit\Entities\DomainEventLog\ValueObjects\SubjectId;
use App\Domain\Audit\Entities\DomainEventLog\ValueObjects\SubjectType;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;

final class DomainEventLogModel extends ModelWithUlid
{
    public $timestamps = false;

    protected $table = 'domain_event_logs';

    protected $fillable = [
        'id', 'event_name', 'subject_type', 'subject_id',
        'previous_snapshot', 'current_snapshot', 'payload',
        'occurred_at', 'created_at',
    ];

    protected $casts = [
        'previous_snapshot' => 'array',
        'current_snapshot' => 'array',
        'payload' => 'array',
        'occurred_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): DomainEventLog
    {
        return new DomainEventLog(
            id: DomainEventLogId::fromBinary($this->id),
            eventName: EventName::fromString($this->event_name),
            subjectType: SubjectType::fromString($this->subject_type),
            subjectId: SubjectId::fromBinary($this->subject_id),
            previousSnapshot: $this->previous_snapshot,
            currentSnapshot: $this->current_snapshot,
            payload: $this->payload,
            occurredAt: $this->occurred_at,
            createdAt: $this->created_at,
        );
    }
}
