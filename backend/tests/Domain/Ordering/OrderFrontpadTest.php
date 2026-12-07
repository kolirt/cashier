<?php

declare(strict_types=1);

use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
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
use App\Domain\Ordering\ValueObjects\Cents;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\PaymentMethodId;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;

function makeFrontpadOrder(): Order
{
    return OrderContext::place(
        shopId: ShopId::generate(),
        regionId: RegionId::generate(),
        zoneId: null,
        kitchenId: null,
        clientId: null,
        customer: new OrderCustomer('+380670000000', 'Ігор', null),
        geo: new OrderGeo(50.0, 30.0),
        address: new OrderAddress(null, 'вул. Тестова', '1', null, null, null, null, null),
        delivery: new OrderDelivery(DeliveryType::Now, null, null),
        payment: new OrderPayment(PaymentMethodId::generate(), 'cash', 'Готівка'),
        totals: new OrderTotals(
            Cents::fromInt(10000),
            Cents::fromInt(0),
            Cents::fromInt(3000),
            Cents::fromInt(0),
            Cents::fromInt(0),
            Cents::fromInt(13000),
        ),
        paymentStatus: PaymentStatus::Success,
        needReceipt: false,
        autoConfirm: false,
        personCount: 1,
        products: [
            OrderProduct::create(
                productVariationId: ProductVariationId::generate(),
                productId: ProductId::generate(),
                name: 'Маргарита',
                unitPrice: Cents::fromInt(10000),
                quantity: 1,
                total: Cents::fromInt(10000),
                discountAmount: Cents::fromInt(0),
                discountSource: OrderDiscountSource::None,
                discountSourceId: null,
            ),
        ],
    )->getOrder();
}

it('starts with an empty frontpad state', function () {
    $order = makeFrontpadOrder();

    expect($order->isSentToFrontpad())->toBeFalse()
        ->and($order->isFrontpadSending())->toBeFalse()
        ->and($order->getFrontpadId())->toBeNull()
        ->and($order->getFrontpadNumber())->toBeNull()
        ->and($order->getLastFrontpadCode())->toBeNull();
});

it('raises and lowers the send semaphore', function () {
    $order = makeFrontpadOrder();

    $order->markFrontpadSending(['product' => ['101']]);

    expect($order->isFrontpadSending())->toBeTrue()
        ->and($order->getFrontpadData())->toBe(['product' => ['101']])
        ->and($order->getFrontpadSendingAt())->not->toBeNull()
        ->and($order->isPropertyDirty('frontpadSending'))->toBeTrue();

    $order->markFrontpadFailed();

    expect($order->isFrontpadSending())->toBeFalse()
        ->and($order->isSentToFrontpad())->toBeFalse();
});

it('records the frontpad identifiers on a successful send', function () {
    $order = makeFrontpadOrder();

    $order->markFrontpadSending();
    $order->markFrontpadSent('900123', 'A-42');

    expect($order->isSentToFrontpad())->toBeTrue()
        ->and($order->isFrontpadSending())->toBeFalse()
        ->and($order->getFrontpadId())->toBe('900123')
        ->and($order->getFrontpadNumber())->toBe('A-42');
});

it('stores the last frontpad status code without touching order status', function () {
    $order = makeFrontpadOrder();
    $before = $order->getStatus();

    $order->applyFrontpadStatus('7');

    expect($order->getLastFrontpadCode())->toBe('7')
        ->and($order->getStatus())->toBe($before);
});
