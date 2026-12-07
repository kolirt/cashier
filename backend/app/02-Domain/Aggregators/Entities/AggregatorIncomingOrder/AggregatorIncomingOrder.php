<?php

declare(strict_types=1);

namespace App\Domain\Aggregators\Entities\AggregatorIncomingOrder;

use App\Domain\Aggregators\Entities\AggregatorIncomingOrder\Enums\IncomingOrderStatus;
use App\Domain\Aggregators\Entities\AggregatorIncomingOrder\ValueObjects\AggregatorIncomingOrderId;
use App\Domain\Aggregators\Enums\AggregatorType;
use App\Domain\Aggregators\ValueObjects\ExternalCode;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

/**
 * The raw, idempotent record of an aggregator order webhook. Uniqueness is on
 * (aggregator, external_code) so a re-delivered webhook never spawns a second
 * internal order. Carries the original payload and, once transformed, a link to
 * the created {@see OrderId}.
 */
final class AggregatorIncomingOrder extends Entity
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        protected AggregatorIncomingOrderId $id,
        protected AggregatorType $aggregator,
        protected ShopId $shopId,
        protected ExternalCode $externalCode,
        protected array $payload,
        protected ?OrderId $orderId,
        protected IncomingOrderStatus $status,
        protected ?string $error,
        protected ?DateTimeImmutable $processedAt,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function receive(
        AggregatorType $aggregator,
        ShopId $shopId,
        ExternalCode $externalCode,
        array $payload,
        IncomingOrderStatus $status = IncomingOrderStatus::Received,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: AggregatorIncomingOrderId::generate(),
            aggregator: $aggregator,
            shopId: $shopId,
            externalCode: $externalCode,
            payload: $payload,
            orderId: null,
            status: $status,
            error: null,
            processedAt: null,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->markAsCreated();

        return $entity;
    }

    public function isProcessed(): bool
    {
        return $this->status === IncomingOrderStatus::Processed;
    }

    public function markProcessed(OrderId $orderId): void
    {
        $this->changeOrderId($orderId);
        $this->changeStatus(IncomingOrderStatus::Processed);
        $this->changeError(null);
        $this->changeProcessedAt(new DateTimeImmutable);
    }

    public function markFailed(string $error): void
    {
        $this->changeStatus(IncomingOrderStatus::Failed);
        $this->changeError($error);
    }

    public function markCanceled(): void
    {
        $this->changeStatus(IncomingOrderStatus::Canceled);
        $this->changeProcessedAt(new DateTimeImmutable);
    }

    public function guard(): void {}

    protected function changeable(): array
    {
        return ['orderId', 'status', 'error', 'processedAt'];
    }
}
