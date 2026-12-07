<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\AggregatorIncomingOrder\AggregatorIncomingOrderRepositoryInterface;
use App\Domain\Aggregators\Entities\AggregatorIncomingOrder\AggregatorIncomingOrder;
use App\Domain\Aggregators\Entities\AggregatorIncomingOrder\Enums\IncomingOrderStatus;
use App\Domain\Aggregators\Entities\AggregatorIncomingOrder\ValueObjects\AggregatorIncomingOrderId;
use App\Domain\Aggregators\Enums\AggregatorType;
use App\Domain\Aggregators\ValueObjects\ExternalCode;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\AggregatorIncomingOrderModel;
use DateTimeImmutable;

final class EloquentAggregatorIncomingOrderRepository extends EloquentRepository implements AggregatorIncomingOrderRepositoryInterface
{
    public function find(AggregatorIncomingOrderId $id): ?AggregatorIncomingOrder
    {
        /** @var AggregatorIncomingOrderModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function findByExternalCode(
        AggregatorType $aggregator,
        ExternalCode $externalCode,
    ): ?AggregatorIncomingOrder {
        /** @var AggregatorIncomingOrderModel|null $model */
        $model = AggregatorIncomingOrderModel::query()
            ->where('aggregator', $aggregator->getValue())
            ->where('external_code', $externalCode->getValue())
            ->first();

        return $model?->toEntity();
    }

    public function findStuck(DateTimeImmutable $olderThan): array
    {
        return AggregatorIncomingOrderModel::query()
            ->where('status', IncomingOrderStatus::Received->getValue())
            ->whereNull('order_id')
            ->whereNull('error')
            ->where('created_at', '<', $olderThan)
            ->get()
            ->map(fn (AggregatorIncomingOrderModel $model) => $model->toEntity())
            ->all();
    }

    public function save(AggregatorIncomingOrder $incoming): void
    {
        if ($incoming->isCreated()) {
            AggregatorIncomingOrderModel::query()->create([
                'id' => $incoming->getId()->getValueAsBinary(),
                'aggregator' => $incoming->getAggregator()->getValue(),
                'shop_id' => $incoming->getShopId()->getValueAsBinary(),
                'external_code' => $incoming->getExternalCode()->getValue(),
                'payload' => $incoming->getPayload(),
                'order_id' => $incoming->getOrderId()?->getValueAsBinary(),
                'status' => $incoming->getStatus()->getValue(),
                'error' => $incoming->getError(),
                'processed_at' => $incoming->getProcessedAt(),
            ]);
        } elseif ($incoming->isDirty()) {
            AggregatorIncomingOrderModel::query()
                ->where('id', $incoming->getId()->getValueAsBinary())
                ->update($this->onlyDirty($incoming, [
                    'orderId' => ['order_id' => $incoming->getOrderId()?->getValueAsBinary()],
                    'status' => ['status' => $incoming->getStatus()->getValue()],
                    'error' => ['error' => $incoming->getError()],
                    'processedAt' => ['processed_at' => $incoming->getProcessedAt()],
                ]));
        }

        $incoming->markAsPersisted();
    }

    public function delete(AggregatorIncomingOrderId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return AggregatorIncomingOrderModel::class;
    }
}
