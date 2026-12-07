<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\AggregatorIncomingOrder;

use App\Domain\Aggregators\Entities\AggregatorIncomingOrder\AggregatorIncomingOrder;
use App\Domain\Aggregators\Entities\AggregatorIncomingOrder\ValueObjects\AggregatorIncomingOrderId;
use App\Domain\Aggregators\Enums\AggregatorType;
use App\Domain\Aggregators\ValueObjects\ExternalCode;
use DateTimeImmutable;

interface AggregatorIncomingOrderRepositoryInterface
{
    public function find(AggregatorIncomingOrderId $id): ?AggregatorIncomingOrder;

    public function findByExternalCode(
        AggregatorType $aggregator,
        ExternalCode $externalCode,
    ): ?AggregatorIncomingOrder;

    /**
     * Incoming orders that arrived but were never turned into an order and
     * carry no error — a lost dispatch that the retry command re-queues.
     *
     * @return list<AggregatorIncomingOrder>
     */
    public function findStuck(DateTimeImmutable $olderThan): array;

    public function save(AggregatorIncomingOrder $incoming): void;

    public function delete(AggregatorIncomingOrderId $id): void;
}
