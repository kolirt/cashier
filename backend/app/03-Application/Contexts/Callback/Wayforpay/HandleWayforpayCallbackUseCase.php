<?php

declare(strict_types=1);

namespace App\Application\Contexts\Callback\Wayforpay;

use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Repositories\PaymentMethod\Criteria\PaymentMethodRegionCriteria;
use App\Application\Interfaces\Repositories\PaymentMethod\PaymentMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionShopCriteria;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Application\Interfaces\Services\WayforpayGatewayInterface;
use App\Application\Services\LoyaltyLedger;
use App\Domain\Ordering\Entities\Order\Contexts\OrderContext;
use App\Domain\Ordering\Entities\Order\Order;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\ShopManagement\Entities\PaymentMethod\Enums\PaymentMethodType;
use App\Domain\ShopManagement\Entities\PaymentMethod\PaymentMethod;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\Exceptions\EntityNotFoundException;
use DomainException;
use Illuminate\Support\Facades\Log;

/**
 * The WayForPay webhook handler: resolve the shop and the matching merchant
 * config, verify the inbound signature, settle the order (Approved → paid +
 * reward accrual; Declined → payment error; Pending → logged), and answer with
 * the signed `accept` acknowledgement.
 */
final readonly class HandleWayforpayCallbackUseCase
{
    public function __construct(
        private ShopRepositoryInterface $shops,
        private RegionRepositoryInterface $regions,
        private PaymentMethodRepositoryInterface $paymentMethods,
        private OrderRepositoryInterface $orders,
        private LoyaltyLedger $ledger,
        private WayforpayGatewayInterface $wayforpay,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function execute(string $shopId, array $payload): array
    {
        $shop = $this->shops->find(ShopId::fromString($shopId));

        if (is_null($shop)) {
            throw EntityNotFoundException::create('Shop', $shopId);
        }

        $method = $this->matchMethod($shopId, (string) ($payload['merchantAccount'] ?? ''));

        if (is_null($method)) {
            throw new DomainException(__('orders.payment_method_invalid'));
        }

        $secret = $method->getWayforpayConfig()->getMerchantSecret();

        if (!$this->wayforpay->verifyCallback($payload, $secret)) {
            throw new DomainException(__('orders.wayforpay_bad_signature'));
        }

        $orderReference = (string) ($payload['orderReference'] ?? '');
        $order = $this->orders->find(OrderId::fromString($orderReference));

        if (is_null($order) || $order->getShopId()->notEquals($shop->getId())) {
            throw EntityNotFoundException::create('Order', $orderReference);
        }

        match ((string) ($payload['transactionStatus'] ?? '')) {
            'Approved' => $this->settle($order, $payload),
            'Declined' => $this->fail($order, $payload),
            default => Log::info('Wayforpay pending callback', ['order' => $orderReference]),
        };

        return $this->wayforpay->acceptResponse($orderReference, $secret);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function settle(Order $order, array $payload): void
    {
        if ($order->isPaid()) {
            return;
        }

        $events = $this->transaction->execute(function () use ($order, $payload): array {
            (new OrderContext($order))->markPaid($payload);
            $this->orders->save($order);

            $events = [$order];

            $clientId = $order->getClientId();

            if (!is_null($clientId)) {
                foreach ($this->ledger->rewardForOrder(
                    $clientId,
                    $order->getRegionId(),
                    Cents::fromInt($order->getTotals()->total->getValue()),
                    $order->getId(),
                ) as $balance) {
                    $events[] = $balance;
                }
            }

            return $events;
        });

        $this->eventDispatcher->dispatchAll($events);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function fail(Order $order, array $payload): void
    {
        if ($order->isPaid()) {
            return;
        }

        $this->transaction->execute(function () use ($order, $payload): void {
            $order->markPaymentFailed($payload);
            $this->orders->save($order);
        });
    }

    private function matchMethod(string $shopId, string $merchantAccount): ?PaymentMethod
    {
        $regions = $this->regions->withCriteria(new RegionShopCriteria($shopId))->get();

        foreach ($regions as $region) {
            $methods = $this->paymentMethods
                ->withCriteria(new PaymentMethodRegionCriteria($region->getId()->getValueAsString()))
                ->get();

            foreach ($methods as $method) {
                /** @var PaymentMethod $method */
                $config = $method->getWayforpayConfig();

                if ($method->getType() === PaymentMethodType::Wayforpay
                    && !is_null($config)
                    && $config->getMerchantAccount() === $merchantAccount) {
                    return $method;
                }
            }
        }

        return null;
    }
}
