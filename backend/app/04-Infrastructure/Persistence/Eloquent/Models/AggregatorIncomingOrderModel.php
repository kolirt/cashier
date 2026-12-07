<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Aggregators\Entities\AggregatorIncomingOrder\AggregatorIncomingOrder;
use App\Domain\Aggregators\Entities\AggregatorIncomingOrder\Enums\IncomingOrderStatus;
use App\Domain\Aggregators\Entities\AggregatorIncomingOrder\ValueObjects\AggregatorIncomingOrderId;
use App\Domain\Aggregators\Enums\AggregatorType;
use App\Domain\Aggregators\ValueObjects\ExternalCode;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use DateTimeImmutable;

class AggregatorIncomingOrderModel extends ModelWithUlid
{
    protected $table = 'aggregator_incoming_orders';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'aggregator',
        'shop_id',
        'external_code',
        'payload',
        'order_id',
        'status',
        'error',
        'processed_at',
    ];

    protected $casts = [
        'aggregator' => AggregatorType::class,
        'status' => IncomingOrderStatus::class,
        'payload' => 'array',
        'processed_at' => 'immutable_datetime',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): AggregatorIncomingOrder
    {
        return new AggregatorIncomingOrder(
            id: AggregatorIncomingOrderId::fromBinary($this->id),
            aggregator: $this->aggregator,
            shopId: ShopId::fromBinary($this->shop_id),
            externalCode: ExternalCode::fromString($this->external_code),
            payload: $this->payload ?? [],
            orderId: is_null($this->order_id) ? null : OrderId::fromBinary($this->order_id),
            status: $this->status,
            error: $this->error,
            processedAt: is_null($this->processed_at)
                ? null
                : DateTimeImmutable::createFromInterface($this->processed_at),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
