<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Checkout;

use App\Application\Contexts\Web\Orders\Shared\OrderResponse;
use App\Application\Interfaces\Repositories\Certificate\CertificateRepositoryInterface;
use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientBalance\ClientBalanceRepositoryInterface;
use App\Application\Interfaces\Repositories\Discount\Criteria\DiscountIsActiveCriteria;
use App\Application\Interfaces\Repositories\Discount\Criteria\DiscountRegionCriteria;
use App\Application\Interfaces\Repositories\Discount\DiscountRepositoryInterface;
use App\Application\Interfaces\Repositories\Kitchen\Criteria\KitchenIsActiveCriteria;
use App\Application\Interfaces\Repositories\Kitchen\Criteria\KitchenRegionCriteria;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Repositories\PaymentMethod\PaymentMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Application\Interfaces\Repositories\Promocode\PromocodeRepositoryInterface;
use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionIsActiveCriteria;
use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionRegionCriteria;
use App\Application\Interfaces\Repositories\Promotion\PromotionRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionIsActiveCriteria;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionShopCriteria;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneIsActiveCriteria;
use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneKitchenCriteria;
use App\Application\Interfaces\Repositories\Zone\ZoneRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Application\Interfaces\Services\WayforpayGatewayInterface;
use App\Application\Services\LoyaltyLedger;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\Clients\Entities\Client\Client;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeId;
use App\Domain\Loyalty\Entities\ClientTransaction\Enums\TransactionType;
use App\Domain\Ordering\Entities\Order\Contexts\OrderContext;
use App\Domain\Ordering\Entities\Order\Enums\DeliveryType;
use App\Domain\Ordering\Entities\Order\Enums\OrderDiscountSource;
use App\Domain\Ordering\Entities\Order\Enums\PaymentStatus;
use App\Domain\Ordering\Entities\Order\Order;
use App\Domain\Ordering\Entities\Order\OrderProduct;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderAddress;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderCustomer;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderDelivery;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderGeo;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderPayment;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderTotals;
use App\Domain\Ordering\ValueObjects\Cents as OrderCents;
use App\Domain\Promo\Entities\Certificate\Certificate;
use App\Domain\Promo\Entities\Certificate\Contexts\CertificateCrmContext;
use App\Domain\Promo\Services\Cart\Cart;
use App\Domain\Promo\Services\Cart\CartItem;
use App\Domain\Promo\Services\DiscountCalculator;
use App\Domain\Promo\Services\PromocodeClientPolicy;
use App\Domain\Promo\Services\Results\DiscountCalculationResult;
use App\Domain\Promo\ValueObjects\Cents as PromoCents;
use App\Domain\Promo\ValueObjects\CertificateCode;
use App\Domain\Promo\ValueObjects\PromocodeCode;
use App\Domain\Promo\ValueObjects\Quantity as PromoQuantity;
use App\Domain\ShopManagement\Entities\Kitchen\Kitchen;
use App\Domain\ShopManagement\Entities\PaymentMethod\Enums\PaymentMethodType;
use App\Domain\ShopManagement\Entities\PaymentMethod\PaymentMethod;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\PaymentMethodId;
use App\Domain\ShopManagement\Entities\Region\Region;
use App\Domain\ShopManagement\Entities\Shop\Shop;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\Entities\Zone\Zone;
use App\Domain\ShopManagement\Services\DeliveryZoneResolver;
use App\Shared\Exceptions\EntityNotFoundException;
use DateTimeImmutable;
use DomainException;
use Illuminate\Validation\ValidationException;

/**
 * The storefront checkout engine. Resolves the delivery zone/region by GPS,
 * prices the cart through the promo engine, then layers the client-dependent
 * settlements (certificate → bonuses → delivery) the calculator cannot do, and
 * finally persists the order with a full per-line discount trace — all in one
 * transaction. Bonuses accrue on successful payment (immediately for cash,
 * in the webhook for WayForPay).
 */
final readonly class CheckoutUseCase
{
    public function __construct(
        private ShopRepositoryInterface $shops,
        private RegionRepositoryInterface $regions,
        private KitchenRepositoryInterface $kitchens,
        private ZoneRepositoryInterface $zones,
        private ProductVariationRepositoryInterface $variations,
        private ProductRepositoryInterface $products,
        private PromotionRepositoryInterface $promotions,
        private DiscountRepositoryInterface $discounts,
        private PromocodeRepositoryInterface $promocodes,
        private CertificateRepositoryInterface $certificates,
        private PaymentMethodRepositoryInterface $paymentMethods,
        private OrderRepositoryInterface $orders,
        private ClientRepositoryInterface $clients,
        private ClientBalanceRepositoryInterface $balances,
        private DiscountCalculator $calculator,
        private DeliveryZoneResolver $zoneResolver,
        private PromocodeClientPolicy $promocodePolicy,
        private LoyaltyLedger $ledger,
        private WayforpayGatewayInterface $wayforpay,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CheckoutInput $input): CheckoutResponse
    {
        $shopId = ShopId::fromString($input->shopId);

        $shop = $this->shops->find($shopId);

        if (is_null($shop)) {
            throw EntityNotFoundException::create('Shop', $input->shopId);
        }

        if ($input->positions === []) {
            throw ValidationException::withMessages(['positions' => __('orders.empty_cart')]);
        }

        $client = $this->resolveClient($input, $shopId);

        // 1. Locate the delivery zone (and thus kitchen/region) by GPS.
        [$zone, $kitchen, $region] = $this->locateZone($shopId, $input);

        $now = new DateTimeImmutable;

        // 2. Build the cart from the requested variations.
        [$cart, $lines] = $this->buildCart($input);
        $subtotal = $cart->total();

        // 3. Automatic + promocode discounts via the promo engine.
        $result = $this->calculateDiscounts($input, $region, $client, $cart, $now);
        $discountTotal = $result->totalDiscount;
        $payable = $result->payable;

        // 4. Certificate: applied over the post-discount payable.
        $certificate = null;
        $certificateAmount = 0;

        if (!is_null($input->certificateCode)) {
            [$certificate, $certificateAmount] = $this->applyCertificate($input, $shopId, $client, $payable, $now);
            $payable -= $certificateAmount;
        }

        // 5. Bonus withdrawals (authenticated clients only) — planned here,
        //    executed through the ledger inside the transaction.
        $bonusPlan = [];
        $bonusTotal = 0;

        if (!is_null($client)) {
            [$bonusPlan, $bonusTotal] = $this->planBonusWithdrawals($input, $client, $payable);
            $payable -= $bonusTotal;
        }

        // 6. Delivery pricing.
        $quote = $this->zoneResolver->quote($zone, $subtotal);

        if ($quote->belowMin) {
            throw ValidationException::withMessages(['subtotal' => __('orders.below_min')]);
        }

        $deliveryPrice = $result->freeDelivery ? 0 : $quote->price;
        $total = $payable + $deliveryPrice;

        // 7. Payment method.
        $method = $this->resolvePaymentMethod($input, $region);
        $isWayforpay = $method->getType() === PaymentMethodType::Wayforpay;
        $paymentStatus = $isWayforpay ? PaymentStatus::Processing : PaymentStatus::Success;

        $locale = $shop->getLanguages()->default();

        $orderProducts = $this->buildOrderLines($lines, $result);

        $context = OrderContext::place(
            shopId: $shopId,
            regionId: $region->getId(),
            zoneId: $zone->getId(),
            kitchenId: $kitchen->getId(),
            clientId: $client?->getId(),
            customer: new OrderCustomer(
                phone: $this->resolvePhone($input, $client),
                firstName: $input->customerFirstName ?? $client?->getName()?->getValue(),
                email: $input->customerEmail ?? $client?->getEmail()?->getValue(),
            ),
            geo: new OrderGeo($input->lat, $input->lng),
            address: new OrderAddress(
                cityId: $input->cityId,
                street: $input->street,
                house: $input->house,
                flat: $input->flat,
                porch: $input->porch,
                code: $input->code,
                floor: $input->floor,
                comment: $input->comment,
            ),
            delivery: new OrderDelivery(
                type: DeliveryType::from($input->deliveryType),
                date: $input->deliveryDate,
                time: $input->deliveryTime,
            ),
            payment: new OrderPayment(
                methodId: $method->getId(),
                code: $method->getType()->getValue(),
                name: $method->getName()->get($locale) ?? $method->getType()->getValue(),
            ),
            totals: new OrderTotals(
                subtotal: OrderCents::fromInt($subtotal),
                discount: OrderCents::fromInt($discountTotal),
                deliveryPrice: OrderCents::fromInt($deliveryPrice),
                certificateAmount: OrderCents::fromInt($certificateAmount),
                bonusAmount: OrderCents::fromInt($bonusTotal),
                total: OrderCents::fromInt(max(0, $total)),
            ),
            paymentStatus: $paymentStatus,
            needReceipt: $input->needReceipt,
            autoConfirm: $input->autoConfirm,
            personCount: max(1, $input->personCount),
            products: $orderProducts,
        );

        $order = $context->getOrder();

        $touched = $this->transaction->execute(function () use (
            $order,
            $certificate,
            $bonusPlan,
            $client,
            $region,
            $isWayforpay,
            $total,
        ): array {
            $this->orders->save($order);

            $events = [$order];

            if (!is_null($certificate)) {
                $this->certificates->save($certificate);
                $events[] = $certificate;
            }

            foreach ($bonusPlan as $plan) {
                $events[] = $this->ledger->debit(
                    clientId: $client->getId(),
                    balanceTypeId: $plan['balanceTypeId'],
                    amount: PromoCents::fromInt($plan['amount']),
                    type: TransactionType::CheckoutWithdraw,
                    source: 'checkout_withdraw',
                    orderId: $order->getId(),
                );
            }

            // Cash / card-on-site are settled at once: accrue the reward now.
            if (!$isWayforpay && !is_null($client)) {
                foreach ($this->ledger->rewardForOrder($client->getId(), $region->getId(), PromoCents::fromInt($total), $order->getId()) as $balance) {
                    $events[] = $balance;
                }
            }

            return $events;
        });

        $this->eventDispatcher->dispatchAll($touched);

        $purchase = $isWayforpay ? $this->buildPurchase($order, $shop, $method) : null;

        return new CheckoutResponse(OrderResponse::fromEntity($order), $purchase);
    }

    private function resolveClient(CheckoutInput $input, ShopId $shopId): ?Client
    {
        if (is_null($input->clientId)) {
            return null;
        }

        $client = $this->clients->find(ClientId::fromString($input->clientId));

        if (is_null($client) || $client->getShopId()->notEquals($shopId)) {
            throw EntityNotFoundException::create('Client', $input->clientId);
        }

        if (!$client->getIsActive()->getValue()) {
            throw new DomainException(__('clients.inactive'));
        }

        return $client;
    }

    /**
     * @return array{0: Zone, 1: Kitchen, 2: Region}
     */
    private function locateZone(ShopId $shopId, CheckoutInput $input): array
    {
        if (is_null($input->lat) || is_null($input->lng)) {
            throw ValidationException::withMessages(['lat' => __('orders.coordinates_required')]);
        }

        $regionById = [];
        $kitchenByZone = [];
        $kitchenRegion = [];
        $allZones = [];

        $regions = $this->regions
            ->withCriteria(new RegionShopCriteria($shopId->getValueAsString()))
            ->withCriteria(new RegionIsActiveCriteria(true))
            ->get();

        foreach ($regions as $region) {
            $regionById[$region->getId()->getValueAsString()] = $region;

            $kitchens = $this->kitchens
                ->withCriteria(new KitchenRegionCriteria($region->getId()->getValueAsString()))
                ->withCriteria(new KitchenIsActiveCriteria(true))
                ->get();

            foreach ($kitchens as $kitchen) {
                $kitchenRegion[$kitchen->getId()->getValueAsString()] = $region->getId()->getValueAsString();

                $zones = $this->zones
                    ->withCriteria(new ZoneKitchenCriteria($kitchen->getId()->getValueAsString()))
                    ->withCriteria(new ZoneIsActiveCriteria(true))
                    ->get();

                foreach ($zones as $zone) {
                    $allZones[] = $zone;
                    $kitchenByZone[$zone->getId()->getValueAsString()] = $kitchen;
                }
            }
        }

        $zone = $this->zoneResolver->locate($allZones, $input->lat, $input->lng);

        if (is_null($zone)) {
            throw new DomainException(__('orders.delivery_unavailable'));
        }

        $kitchen = $kitchenByZone[$zone->getId()->getValueAsString()];
        $region = $regionById[$kitchenRegion[$kitchen->getId()->getValueAsString()]];

        return [$zone, $kitchen, $region];
    }

    /**
     * @return array{0: Cart, 1: list<array{variationId: ProductVariationId, productId: mixed, name: string, unitPrice: int, quantity: int}>}
     */
    private function buildCart(CheckoutInput $input): array
    {
        $items = [];
        $lines = [];

        foreach ($input->positions as $position) {
            $variation = $this->variations->find(ProductVariationId::fromString($position->variationId));

            if (is_null($variation)) {
                throw EntityNotFoundException::create('ProductVariation', $position->variationId);
            }

            if ($position->quantity < 1) {
                throw ValidationException::withMessages(['positions' => __('orders.invalid_quantity')]);
            }

            $product = $this->products->find($variation->getProductId());
            $categoryId = $product?->getCategoryId();
            $unitPrice = $variation->getPrice()->getValue();

            $items[] = new CartItem(
                variationId: $variation->getId(),
                productId: $variation->getProductId(),
                categoryId: $categoryId,
                unitPrice: PromoCents::fromInt($unitPrice),
                quantity: PromoQuantity::fromInt($position->quantity),
            );

            $lines[] = [
                'variationId' => $variation->getId(),
                'productId' => $variation->getProductId(),
                'name' => $product?->getName()->get('uk')
                    ?? ($product?->getName()->toArray()[array_key_first($product->getName()->toArray())] ?? ''),
                'unitPrice' => $unitPrice,
                'quantity' => $position->quantity,
            ];
        }

        return [Cart::fromItems($items), $lines];
    }

    private function calculateDiscounts(
        CheckoutInput $input,
        Region $region,
        ?Client $client,
        Cart $cart,
        DateTimeImmutable $now,
    ): DiscountCalculationResult {
        $regionId = $region->getId()->getValueAsString();

        $promotions = $this->promotions
            ->withCriteria(new PromotionRegionCriteria($regionId))
            ->withCriteria(new PromotionIsActiveCriteria(true))
            ->get();

        $discounts = $this->discounts
            ->withCriteria(new DiscountRegionCriteria($regionId))
            ->withCriteria(new DiscountIsActiveCriteria(true))
            ->get();

        $promocode = null;

        if (!is_null($input->promocode)) {
            $promocode = $this->promocodes->findByCode($region->getId(), PromocodeCode::fromString($input->promocode));

            if (is_null($promocode)) {
                throw ValidationException::withMessages(['promocode' => __('orders.promocode_invalid')]);
            }

            $authenticated = !is_null($client);
            $priorOrders = $authenticated ? $this->orders->countForClient($client->getId()) : 0;
            $usedThisCode = $authenticated && $this->orders->clientUsedPromocode($client->getId(), $input->promocode);

            if (!$this->promocodePolicy->isUsableBy($promocode, $authenticated, $priorOrders, $usedThisCode)) {
                throw ValidationException::withMessages(['promocode' => __('orders.promocode_not_usable')]);
            }
        }

        return $this->calculator->calculate($cart, $promotions, $discounts, $promocode, null, $now);
    }

    /**
     * @return array{0: Certificate, 1: int}
     */
    private function applyCertificate(
        CheckoutInput $input,
        ShopId $shopId,
        ?Client $client,
        int $payable,
        DateTimeImmutable $now,
    ): array {
        $certificate = $this->certificates->findByCodeForShop($shopId, CertificateCode::fromString($input->certificateCode));

        if (is_null($certificate) || !$certificate->isRedeemableAt($now)) {
            throw ValidationException::withMessages(['certificate_code' => __('orders.certificate_invalid')]);
        }

        $boundClient = $certificate->getClientId();

        if (!is_null($boundClient) && (is_null($client) || $client->getId()->notEquals($boundClient))) {
            throw ValidationException::withMessages(['certificate_code' => __('orders.certificate_not_owned')]);
        }

        $amount = min($certificate->getBalance()->getValue(), $payable);

        if ($amount > 0) {
            (new CertificateCrmContext($certificate))->redeem(PromoCents::fromInt($amount), $now);
        }

        return [$certificate, $amount];
    }

    /**
     * @return array{0: list<array{balanceTypeId: BalanceTypeId, amount: int}>, 1: int}
     */
    private function planBonusWithdrawals(CheckoutInput $input, Client $client, int $payable): array
    {
        $plan = [];
        $total = 0;

        foreach ($input->bonusWithdraw as $withdraw) {
            $remaining = $payable - $total;

            if ($remaining <= 0 || $withdraw->amount < 1) {
                continue;
            }

            $balanceTypeId = BalanceTypeId::fromString($withdraw->balanceTypeId);
            $balance = $this->balances->findFor($client->getId(), $balanceTypeId);
            $available = is_null($balance) ? 0 : $balance->getBalance()->getValue();

            $amount = min($withdraw->amount, $available, $remaining);

            if ($amount < 1) {
                continue;
            }

            $plan[] = ['balanceTypeId' => $balanceTypeId, 'amount' => $amount];
            $total += $amount;
        }

        return [$plan, $total];
    }

    private function resolvePaymentMethod(CheckoutInput $input, Region $region): PaymentMethod
    {
        $method = $this->paymentMethods->find(PaymentMethodId::fromString($input->paymentMethodId));

        if (is_null($method)) {
            throw EntityNotFoundException::create('PaymentMethod', $input->paymentMethodId);
        }

        if ($method->getRegionId()->notEquals($region->getId()) || !$method->getIsActive()->getValue()) {
            throw ValidationException::withMessages(['payment_method_id' => __('orders.payment_method_invalid')]);
        }

        return $method;
    }

    /**
     * @param  list<array{variationId: ProductVariationId, productId: mixed, name: string, unitPrice: int, quantity: int}>  $lines
     * @return list<OrderProduct>
     */
    private function buildOrderLines(array $lines, DiscountCalculationResult $result): array
    {
        $discountByVariation = [];

        foreach ($result->positions() as $position) {
            $vid = $position->variationId->getValueAsString();

            if (!isset($discountByVariation[$vid])) {
                $discountByVariation[$vid] = [
                    'amount' => 0,
                    'source' => OrderDiscountSource::fromPromo($position->source),
                    'sourceId' => $position->sourceId,
                ];
            }

            $discountByVariation[$vid]['amount'] += $position->amount;
        }

        $products = [];

        foreach ($lines as $line) {
            $vid = $line['variationId']->getValueAsString();
            $trace = $discountByVariation[$vid] ?? ['amount' => 0, 'source' => OrderDiscountSource::None, 'sourceId' => null];

            $products[] = OrderProduct::create(
                productVariationId: $line['variationId'],
                productId: $line['productId'],
                name: $line['name'],
                unitPrice: OrderCents::fromInt($line['unitPrice']),
                quantity: $line['quantity'],
                total: OrderCents::fromInt($line['unitPrice'] * $line['quantity']),
                discountAmount: OrderCents::fromInt($trace['amount']),
                discountSource: $trace['source'],
                discountSourceId: $trace['sourceId'],
            );
        }

        return $products;
    }

    private function resolvePhone(CheckoutInput $input, ?Client $client): string
    {
        $phone = $client?->getPhone()?->getValue() ?? $input->customerPhone;

        if (is_null($phone) || trim($phone) === '') {
            throw ValidationException::withMessages(['customer_phone' => __('orders.phone_required')]);
        }

        return $phone;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPurchase(Order $order, Shop $shop, PaymentMethod $method): array
    {
        $config = $method->getWayforpayConfig();

        if (is_null($config)) {
            throw new DomainException(__('orders.payment_method_invalid'));
        }

        $domain = $shop->getDomain();
        $merchantDomainName = is_null($domain) ? 'localhost' : $domain->apiDomain();

        return $this->wayforpay->buildPayload(
            $order,
            $config,
            $merchantDomainName,
            $shop->getLanguages()->default(),
        );
    }
}
