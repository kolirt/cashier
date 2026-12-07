<?php

declare(strict_types=1);

namespace App\Application\Contexts\Callback\Aggregator;

use App\Application\Interfaces\Repositories\AggregatorIncomingOrder\AggregatorIncomingOrderRepositoryInterface;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Application\Services\Aggregators\AggregatorRegistry;
use App\Domain\Aggregators\Entities\AggregatorIncomingOrder\AggregatorIncomingOrder;
use App\Domain\Aggregators\Entities\AggregatorIncomingOrder\Enums\IncomingOrderStatus;
use App\Domain\Aggregators\Enums\AggregatorType;
use App\Domain\Aggregators\ValueObjects\ExternalCode;
use App\Domain\ShopManagement\Entities\Shop\Shop;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopDomain;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\Exceptions\EntityNotFoundException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Ingests an aggregator order webhook: resolve the aggregator + shop, verify the
 * signature (stubbed — no dev secret), store the raw payload idempotently
 * (unique per aggregator + order code), and either flag a cancellation or hand
 * the stored record to the processing job. A duplicate order code is a no-op.
 */
final readonly class HandleAggregatorWebhookUseCase
{
    public function __construct(
        private AggregatorRegistry $registry,
        private ShopRepositoryInterface $shops,
        private AggregatorIncomingOrderRepositoryInterface $incomingOrders,
        private OrderRepositoryInterface $orders,
        private TransactionInterface $transaction,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function execute(string $aggregatorKey, string $shopParam, array $payload): AggregatorWebhookResult
    {
        $adapter = $this->registry->forKey($aggregatorKey);

        if (is_null($adapter)) {
            throw EntityNotFoundException::create('Aggregator', $aggregatorKey);
        }

        $type = $adapter->type();
        $shop = $this->resolveShop($shopParam);

        // Signature verification hook. Glovo has no dev secret here, so this is a
        // non-blocking stub — real verification plugs in later.
        $this->verifySignature($type, $shop, $payload);

        $code = $adapter->extractExternalCode($payload);

        if (is_null($code)) {
            Log::warning('Aggregator webhook without an order code ignored', [
                'aggregator' => $type->getValue(),
                'shop_id' => $shop->getId()->getValueAsString(),
            ]);

            return new AggregatorWebhookResult('ignored');
        }

        $externalCode = ExternalCode::fromString($code);
        $existing = $this->incomingOrders->findByExternalCode($type, $externalCode);

        if ($adapter->isCancellation($payload)) {
            return $this->handleCancellation($type, $shop, $externalCode, $payload, $existing);
        }

        // Idempotency: a re-delivered webhook never spawns a second order.
        if (!is_null($existing)) {
            return new AggregatorWebhookResult('duplicate');
        }

        $incoming = AggregatorIncomingOrder::receive($type, $shop->getId(), $externalCode, $payload);
        $this->incomingOrders->save($incoming);

        return new AggregatorWebhookResult('accepted', $incoming->getId()->getValueAsString());
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function handleCancellation(
        AggregatorType $type,
        Shop $shop,
        ExternalCode $externalCode,
        array $payload,
        ?AggregatorIncomingOrder $existing,
    ): AggregatorWebhookResult {
        $this->transaction->execute(function () use ($type, $shop, $externalCode, $payload, $existing): void {
            if (is_null($existing)) {
                // We never saw the order — record the cancellation for the audit
                // trail so a late order webhook is still deduplicated.
                $incoming = AggregatorIncomingOrder::receive(
                    $type,
                    $shop->getId(),
                    $externalCode,
                    $payload,
                    IncomingOrderStatus::Canceled,
                );
                $this->incomingOrders->save($incoming);

                return;
            }

            $existing->markCanceled();
            $this->incomingOrders->save($existing);

            $orderId = $existing->getOrderId();

            if (!is_null($orderId)) {
                $order = $this->orders->find($orderId);

                if (!is_null($order)) {
                    $order->markCancelled();
                    $this->orders->save($order);
                }
            }
        });

        return new AggregatorWebhookResult('canceled');
    }

    private function resolveShop(string $shopParam): Shop
    {
        $shop = Str::isUlid($shopParam)
            ? $this->shops->find(ShopId::fromString($shopParam))
            : $this->shops->findByDomain(ShopDomain::fromString($shopParam));

        if (is_null($shop)) {
            throw EntityNotFoundException::create('Shop', $shopParam);
        }

        return $shop;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function verifySignature(AggregatorType $type, Shop $shop, array $payload): void
    {
        // Intentionally permissive: no aggregator webhook secret is provisioned
        // in this environment. Kept as an explicit seam for real verification.
    }
}
