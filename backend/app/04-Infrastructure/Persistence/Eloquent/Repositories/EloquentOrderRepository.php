<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Ordering\Entities\Order\Order;
use App\Domain\Ordering\Entities\Order\OrderProduct;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderProductModel;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class EloquentOrderRepository extends EloquentRepository implements OrderRepositoryInterface
{
    public function find(OrderId $id): ?Order
    {
        /** @var OrderModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function findByFrontpadId(string $frontpadId): ?Order
    {
        /** @var OrderModel|null $model */
        $model = $this->query()->where('frontpad_id', $frontpadId)->first();

        return $model?->toEntity();
    }

    public function countForClient(ClientId $clientId): int
    {
        return OrderModel::query()
            ->where('client_id', $clientId->getValueAsBinary())
            ->count();
    }

    public function recentForClient(ClientId $clientId, int $limit): array
    {
        return $this->query()
            ->where('client_id', $clientId->getValueAsBinary())
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->map(fn (OrderModel $model) => $model->toEntity())
            ->all();
    }

    public function clientUsedPromocode(ClientId $clientId, string $code): bool
    {
        return OrderModel::query()
            ->where('client_id', $clientId->getValueAsBinary())
            ->whereExists(function ($sub) use ($code) {
                $sub->select(DB::raw(1))
                    ->from(OrderProductModel::table())
                    ->whereColumn(OrderProductModel::table().'.order_id', OrderModel::table().'.id')
                    ->where('discount_source', 'promocode')
                    ->where('discount_source_id', $code);
            })
            ->exists();
    }

    public function save(Order $order): void
    {
        if ($order->isCreated()) {
            $this->insert($order);
        } elseif ($order->isDirty()) {
            /** @var OrderModel $model */
            $model = OrderModel::query()->whereKey($order->getId()->getValueAsBinary())->firstOrFail();

            if ($order->isPropertyDirty('status')) {
                $model->status = $order->getStatus();
            }

            if ($order->isPropertyDirty('paymentStatus')) {
                $model->payment_status = $order->getPaymentStatus();
            }

            if ($order->isPropertyDirty('paymentResponse')) {
                $model->payment_response = $order->getPaymentResponse();
            }

            if ($order->isPropertyDirty('frontpadId')) {
                $model->frontpad_id = $order->getFrontpadId();
            }

            if ($order->isPropertyDirty('frontpadNumber')) {
                $model->frontpad_number = $order->getFrontpadNumber();
            }

            if ($order->isPropertyDirty('frontpadData')) {
                $model->frontpad_data = $order->getFrontpadData();
            }

            if ($order->isPropertyDirty('frontpadSending')) {
                $model->frontpad_sending = $order->getFrontpadSending();
            }

            if ($order->isPropertyDirty('frontpadSendingAt')) {
                $model->frontpad_sending_at = $order->getFrontpadSendingAt();
            }

            if ($order->isPropertyDirty('lastFrontpadCode')) {
                $model->last_frontpad_code = $order->getLastFrontpadCode();
            }

            $model->save();
        }

        $order->markAsPersisted();
    }

    public function delete(OrderId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return OrderModel::class;
    }

    protected function query(): Builder
    {
        return parent::query()->with('products');
    }

    private function insert(Order $order): void
    {
        $totals = $order->getTotals();
        $delivery = $order->getDelivery();
        $customer = $order->getCustomer();
        $address = $order->getAddress();
        $payment = $order->getPayment();
        $geo = $order->getGeo();
        $manual = $order->getManualDiscount();

        OrderModel::query()->create([
            'id' => $order->getId()->getValueAsBinary(),
            'shop_id' => $order->getShopId()->getValueAsBinary(),
            'region_id' => $order->getRegionId()->getValueAsBinary(),
            'zone_id' => $order->getZoneId()?->getValueAsBinary(),
            'kitchen_id' => $order->getKitchenId()?->getValueAsBinary(),
            'client_id' => $order->getClientId()?->getValueAsBinary(),
            'customer_phone' => $customer->phone,
            'customer_first_name' => $customer->firstName,
            'customer_email' => $customer->email,
            'lat' => $geo->lat,
            'lng' => $geo->lng,
            'city_id' => is_null($address->cityId) ? null : Ulid::fromString($address->cityId)->getValueAsBinary(),
            'street' => $address->street,
            'house' => $address->house,
            'flat' => $address->flat,
            'porch' => $address->porch,
            'code' => $address->code,
            'floor' => $address->floor,
            'comment' => $address->comment,
            'delivery_type' => $delivery->type,
            'delivery_date' => $delivery->date,
            'delivery_time' => $delivery->time,
            'payment_method_id' => $payment->methodId->getValueAsBinary(),
            'payment_code' => $payment->code,
            'payment_name' => $payment->name,
            'status' => $order->getStatus(),
            'payment_status' => $order->getPaymentStatus(),
            'payment_response' => $order->getPaymentResponse(),
            'subtotal' => $totals->subtotal->getValue(),
            'discount' => $totals->discount->getValue(),
            'delivery_price' => $totals->deliveryPrice->getValue(),
            'certificate_amount' => $totals->certificateAmount->getValue(),
            'bonus_amount' => $totals->bonusAmount->getValue(),
            'total' => $totals->total->getValue(),
            'need_receipt' => $order->getNeedReceipt(),
            'auto_confirm' => $order->getAutoConfirm(),
            'person_count' => $order->getPersonCount(),
            'aggregator_service_lines' => $order->getAggregatorServiceLines(),
            'manual_discount_type' => $manual?->getType()->getValue(),
            'manual_discount_percent' => $manual?->getPercent()?->getValue(),
            'manual_discount_amount' => $manual?->getAmount()?->getValue(),
            'manual_discount_reason' => $manual?->getReason()->getValue(),
            'manual_discount_author_id' => $manual?->getAuthorId()->getValueAsBinary(),
        ]);

        foreach ($order->getProducts() as $product) {
            /** @var OrderProduct $product */
            OrderProductModel::query()->create([
                'id' => $product->id->getValueAsBinary(),
                'order_id' => $order->getId()->getValueAsBinary(),
                'product_variation_id' => $product->productVariationId->getValueAsBinary(),
                'product_id' => $product->productId?->getValueAsBinary(),
                'name' => $product->name,
                'unit_price' => $product->unitPrice->getValue(),
                'quantity' => $product->quantity,
                'total' => $product->total->getValue(),
                'discount_amount' => $product->discountAmount->getValue(),
                'discount_source' => $product->discountSource,
                'discount_source_id' => $product->discountSourceId,
            ]);
        }
    }
}
