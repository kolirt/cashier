<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\CallCenter\PlaceOrder;

use App\Application\Contexts\Crm\CallCenter\Shared\ManualDiscountResolver;
use App\Application\Contexts\Crm\CallCenter\Shared\OperatorCartAssembler;
use App\Application\Contexts\Crm\CallCenter\Shared\OperatorRegionResolver;
use App\Application\Contexts\Web\Orders\Shared\OrderResponse;
use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Application\Interfaces\Repositories\Discount\Criteria\DiscountIsActiveCriteria;
use App\Application\Interfaces\Repositories\Discount\Criteria\DiscountRegionCriteria;
use App\Application\Interfaces\Repositories\Discount\DiscountRepositoryInterface;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Repositories\PaymentMethod\PaymentMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Promocode\PromocodeRepositoryInterface;
use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionIsActiveCriteria;
use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionRegionCriteria;
use App\Application\Interfaces\Repositories\Promotion\PromotionRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Clients\Entities\Client\Client;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Ordering\Entities\Order\Contexts\OrderContext;
use App\Domain\Ordering\Entities\Order\Enums\DeliveryType;
use App\Domain\Ordering\Entities\Order\Enums\OrderDiscountSource;
use App\Domain\Ordering\Entities\Order\Enums\PaymentStatus;
use App\Domain\Ordering\Entities\Order\OrderProduct;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderAddress;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderCustomer;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderDelivery;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderGeo;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderPayment;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderTotals;
use App\Domain\Ordering\ValueObjects\Cents as OrderCents;
use App\Domain\Promo\Entities\Promocode\Promocode;
use App\Domain\Promo\Services\DiscountCalculator;
use App\Domain\Promo\Services\Results\DiscountCalculationResult;
use App\Domain\Promo\ValueObjects\PromocodeCode;
use App\Domain\ShopManagement\Entities\PaymentMethod\Enums\PaymentMethodType;
use App\Domain\ShopManagement\Entities\PaymentMethod\PaymentMethod;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\PaymentMethodId;
use App\Domain\ShopManagement\Entities\Region\Region;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use DateTimeImmutable;
use DomainException;
use Illuminate\Validation\ValidationException;

/**
 * Places an order on the caller's behalf from the operator workstation. Reuses
 * the storefront pricing building blocks (cart assembly, the promo engine) and
 * the same {@see OrderContext::place} → OrderWasCreated → Frontpad + broadcast
 * pipeline. An operator manual discount (with a mandatory reason, authored by
 * the acting operator) is snapshotted onto the order. Gated by the call-center
 * section (Use).
 *
 * Conscious simplifications for this stage: no GPS delivery-zone pricing
 * (delivery price = 0, zone left null), and certificates / bonus withdrawals
 * are not applied (storefront-only for now).
 */
final readonly class PlaceOperatorOrderUseCase
{
    public function __construct(
        private ShopRepositoryInterface $shops,
        private OperatorCartAssembler $assembler,
        private OperatorRegionResolver $regionResolver,
        private ManualDiscountResolver $manualResolver,
        private PromotionRepositoryInterface $promotions,
        private DiscountRepositoryInterface $discounts,
        private PromocodeRepositoryInterface $promocodes,
        private PaymentMethodRepositoryInterface $paymentMethods,
        private OrderRepositoryInterface $orders,
        private ClientRepositoryInterface $clients,
        private DiscountCalculator $calculator,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(PlaceOperatorOrderInput $input): OrderResponse
    {
        $shopId = ShopId::fromString($input->shopId);

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::CallCenter,
            PermissionAction::Use,
            scopeShopId: $shopId,
        );

        $shop = $this->shops->find($shopId);

        if (is_null($shop)) {
            throw EntityNotFoundException::create('Shop', $input->shopId);
        }

        $region = $this->regionResolver->resolve($shopId, $input->regionId);
        $kitchen = $this->regionResolver->firstKitchen($region);
        $client = $this->resolveClient($input, $shopId);

        [$cart, $lines] = $this->assembler->assemble($input->items);
        $subtotal = $cart->total();

        $manual = $this->manualResolver->resolve(
            $input->manual,
            CrmUserId::fromString($input->actingUserId),
            reasonRequired: true,
        );

        $promocode = $this->resolvePromocode($input, $region);

        $result = $this->calculator->calculate(
            $cart,
            $this->promotions
                ->withCriteria(new PromotionRegionCriteria($region->getId()->getValueAsString()))
                ->withCriteria(new PromotionIsActiveCriteria(true))
                ->get(),
            $this->discounts
                ->withCriteria(new DiscountRegionCriteria($region->getId()->getValueAsString()))
                ->withCriteria(new DiscountIsActiveCriteria(true))
                ->get(),
            $promocode,
            $manual,
            new DateTimeImmutable,
        );

        $method = $this->resolvePaymentMethod($input, $region);
        $isWayforpay = $method->getType() === PaymentMethodType::Wayforpay;
        $paymentStatus = $isWayforpay ? PaymentStatus::Processing : PaymentStatus::Success;
        $locale = $shop->getLanguages()->default();

        $total = max(0, $subtotal - $result->totalDiscount);

        $context = OrderContext::place(
            shopId: $shopId,
            regionId: $region->getId(),
            zoneId: null,
            kitchenId: $kitchen?->getId(),
            clientId: $client?->getId(),
            customer: new OrderCustomer(
                phone: $input->customerPhone,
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
                discount: OrderCents::fromInt($result->totalDiscount),
                deliveryPrice: OrderCents::fromInt(0),
                certificateAmount: OrderCents::fromInt(0),
                bonusAmount: OrderCents::fromInt(0),
                total: OrderCents::fromInt($total),
            ),
            paymentStatus: $paymentStatus,
            needReceipt: $input->needReceipt,
            autoConfirm: false,
            personCount: max(1, $input->personCount),
            products: $this->buildOrderLines($lines, $result),
            manualDiscount: $manual,
        );

        $order = $context->getOrder();

        $this->transaction->execute(function () use ($order): void {
            $this->orders->save($order);
        });

        $this->eventDispatcher->dispatchAll([$order]);

        return OrderResponse::fromEntity($order);
    }

    private function resolveClient(PlaceOperatorOrderInput $input, ShopId $shopId): ?Client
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

    private function resolvePromocode(PlaceOperatorOrderInput $input, Region $region): ?Promocode
    {
        if (is_null($input->promocode)) {
            return null;
        }

        $promocode = $this->promocodes->findByCode($region->getId(), PromocodeCode::fromString($input->promocode));

        if (is_null($promocode)) {
            throw ValidationException::withMessages(['promocode' => __('orders.promocode_invalid')]);
        }

        return $promocode;
    }

    private function resolvePaymentMethod(PlaceOperatorOrderInput $input, Region $region): PaymentMethod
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
     * @param  list<array{variationId: mixed, productId: mixed, name: string, unitPrice: int, quantity: int}>  $lines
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
}
