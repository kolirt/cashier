<?php

declare(strict_types=1);

use App\Application\Interfaces\Repositories\Category\CategoryRepositoryInterface;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Repositories\PaymentMethod\PaymentMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Repositories\Zone\ZoneRepositoryInterface;
use App\Application\Interfaces\Services\FrontpadClientInterface;
use App\Application\Services\Frontpad\FrontpadOrderPayloadBuilder;
use App\Domain\Catalog\Entities\Category\Category;
use App\Domain\Catalog\Entities\Product\Product;
use App\Domain\Catalog\Entities\ProductVariation\ProductVariation;
use App\Domain\Catalog\ValueObjects\Cents as CatalogCents;
use App\Domain\Catalog\ValueObjects\FrontpadId as CatalogFrontpadId;
use App\Domain\Catalog\ValueObjects\IsActive as CatalogActive;
use App\Domain\Catalog\ValueObjects\SortOrder as CatalogSort;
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
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderPayment;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderTotals;
use App\Domain\Ordering\ValueObjects\Cents;
use App\Domain\ShopManagement\Entities\Kitchen\Kitchen;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\FrontpadId as KitchenFrontpadId;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenName;
use App\Domain\ShopManagement\Entities\PaymentMethod\Enums\PaymentMethodType;
use App\Domain\ShopManagement\Entities\PaymentMethod\PaymentMethod;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\CheckboxPaymentType;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\SortOrder as PaySort;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\WayforpayConfig;
use App\Domain\ShopManagement\Entities\Region\Region;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\SortOrder as RegionSort;
use App\Domain\ShopManagement\Entities\Shop\Contexts\ShopCrmContext;
use App\Domain\ShopManagement\Entities\Shop\Enums\ShopType;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopAuthMethods;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopDomain;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopLanguages;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopName;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\Cents as ZoneCents;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneName;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZonePaths;
use App\Domain\ShopManagement\Entities\Zone\Zone;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Infrastructure\Broadcasting\OrderBroadcast;
use App\Infrastructure\Jobs\Frontpad\SendOrderToFrontpadJob;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Services\Frontpad\FakeFrontpadClient;
use App\Shared\ValueObjects\TranslatableString;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

function fpSeed(): object
{
    $shop = ShopCrmContext::create(
        name: ShopName::fromString('FP Shop'),
        type: ShopType::Web,
        domain: ShopDomain::fromString('fp.example.com'),
        languages: ShopLanguages::fromArray(['uk']),
        authMethods: ShopAuthMethods::fromArray(['phone_otp']),
        isActive: IsActive::fromBool(true),
    )->getShop();
    app(ShopRepositoryInterface::class)->save($shop);

    $region = Region::create(
        shopId: $shop->getId(),
        name: TranslatableString::fromArray(['uk' => 'Центр']),
        isActive: IsActive::fromBool(true),
        sortOrder: RegionSort::fromInt(0),
    );
    app(RegionRepositoryInterface::class)->save($region);

    $kitchen = Kitchen::create(
        regionId: $region->getId(),
        name: KitchenName::fromString('Кухня'),
        frontpadAffiliate: KitchenFrontpadId::optionalFromInt(101),
        frontpadPoint: KitchenFrontpadId::optionalFromInt(202),
        glovoStoreId: null,
        address: null,
        coordinates: null,
        isActive: IsActive::fromBool(true),
    );
    app(KitchenRepositoryInterface::class)->save($kitchen);

    $cash = PaymentMethod::create(
        regionId: $region->getId(),
        name: TranslatableString::fromArray(['uk' => 'Готівка']),
        type: PaymentMethodType::Cash,
        checkboxPaymentType: CheckboxPaymentType::fromString('CASH'),
        wayforpayConfig: null,
        isActive: IsActive::fromBool(true),
        sortOrder: PaySort::fromInt(0),
    );
    app(PaymentMethodRepositoryInterface::class)->save($cash);

    $category = Category::create(
        regionId: $region->getId(),
        name: TranslatableString::fromArray(['uk' => 'Піца']),
        isActive: CatalogActive::fromBool(true),
        sortOrder: CatalogSort::fromInt(0),
    );
    app(CategoryRepositoryInterface::class)->save($category);

    $product = Product::create(
        regionId: $region->getId(),
        categoryId: $category->getId(),
        name: TranslatableString::fromArray(['uk' => 'Маргарита']),
        description: null,
        isActive: CatalogActive::fromBool(true),
        sortOrder: CatalogSort::fromInt(0),
        tagIds: [],
        ingredientIds: [],
        optionIds: [],
    );
    app(ProductRepositoryInterface::class)->save($product);

    $coded = ProductVariation::create(
        productId: $product->getId(),
        frontpadId: CatalogFrontpadId::fromInt(555),
        externalCodes: null,
        price: CatalogCents::fromInt(10000),
        weight: null,
        quantity: null,
        isActive: CatalogActive::fromBool(true),
        sortOrder: CatalogSort::fromInt(0),
    );
    app(ProductVariationRepositoryInterface::class)->save($coded);

    $uncoded = ProductVariation::create(
        productId: $product->getId(),
        frontpadId: null,
        externalCodes: null,
        price: CatalogCents::fromInt(5000),
        weight: null,
        quantity: null,
        isActive: CatalogActive::fromBool(true),
        sortOrder: CatalogSort::fromInt(1),
    );
    app(ProductVariationRepositoryInterface::class)->save($uncoded);

    return (object) [
        'shop' => $shop,
        'region' => $region,
        'kitchen' => $kitchen,
        'cash' => $cash,
        'product' => $product,
        'coded' => $coded,
        'uncoded' => $uncoded,
    ];
}

function fpMakeOrder(object $seed, bool $withUncoded = false, string $discountComment = 'Без цибулі'): Order
{
    $products = [
        OrderProduct::create(
            productVariationId: $seed->coded->getId(),
            productId: $seed->product->getId(),
            name: 'Маргарита',
            unitPrice: Cents::fromInt(10000),
            quantity: 2,
            total: Cents::fromInt(20000),
            discountAmount: Cents::fromInt(0),
            discountSource: OrderDiscountSource::None,
            discountSourceId: null,
        ),
    ];

    if ($withUncoded) {
        $products[] = OrderProduct::create(
            productVariationId: $seed->uncoded->getId(),
            productId: $seed->product->getId(),
            name: 'Без коду',
            unitPrice: Cents::fromInt(5000),
            quantity: 1,
            total: Cents::fromInt(5000),
            discountAmount: Cents::fromInt(0),
            discountSource: OrderDiscountSource::None,
            discountSourceId: null,
        );
    }

    $order = OrderContext::place(
        shopId: $seed->shop->getId(),
        regionId: $seed->region->getId(),
        zoneId: null,
        kitchenId: $seed->kitchen->getId(),
        clientId: null,
        customer: new OrderCustomer('+380670000099', 'Олег', null),
        geo: new OrderGeo(50.0, 30.0),
        address: new OrderAddress(null, 'вул. Хрещатик', '10', '5', '2', null, '3', $discountComment),
        delivery: new OrderDelivery(DeliveryType::Now, null, null),
        payment: new OrderPayment($seed->cash->getId(), 'cash', 'Готівка'),
        totals: new OrderTotals(
            Cents::fromInt(20000),
            Cents::fromInt(1500),
            Cents::fromInt(3000),
            Cents::fromInt(0),
            Cents::fromInt(0),
            Cents::fromInt(21500),
        ),
        paymentStatus: PaymentStatus::Success,
        needReceipt: false,
        autoConfirm: false,
        personCount: 1,
        products: $products,
    )->getOrder();

    app(OrderRepositoryInterface::class)->save($order);

    return $order;
}

// --- Payload builder -------------------------------------------------------

it('builds the frontpad payload, mapping lines and kitchen routing', function () {
    $seed = fpSeed();
    $order = fpMakeOrder($seed, withUncoded: true);

    $payload = app(FrontpadOrderPayloadBuilder::class)->build($order);

    expect($payload['name'])->toBe('Олег')
        ->and($payload['phone'])->toBe('+380670000099')
        ->and($payload['product'])->toBe(['555'])          // uncoded line skipped
        ->and($payload['product_kol'])->toBe([2])
        ->and($payload['product_price'])->toBe(['100.00'])
        ->and($payload['affiliate'])->toBe(101)
        ->and($payload['point'])->toBe(202)
        ->and($payload['street'])->toBe('вул. Хрещатик')
        ->and($payload['home'])->toBe('10')
        ->and($payload['apart'])->toBe('5')
        ->and($payload['descr'])->toBe('Без цибулі')
        ->and($payload['sale_amount'])->toBe('15.00');
});

// --- Job -------------------------------------------------------------------

it('sends a paid order to frontpad and records the identifiers', function () {
    $seed = fpSeed();
    $order = fpMakeOrder($seed);
    $orderId = $order->getId()->getValueAsString();

    /** @var FakeFrontpadClient $fake */
    $fake = app(FrontpadClientInterface::class);
    $fake->willSucceed('900777', 'B-9');

    app()->call([new SendOrderToFrontpadJob($orderId), 'handle']);

    $reloaded = app(OrderRepositoryInterface::class)->find(OrderId::fromString($orderId));

    expect($reloaded->getFrontpadId())->toBe('900777')
        ->and($reloaded->getFrontpadNumber())->toBe('B-9')
        ->and($reloaded->isFrontpadSending())->toBeFalse()
        ->and($fake->calls)->toHaveCount(1);
});

it('does not re-send an order already accepted by frontpad', function () {
    $seed = fpSeed();
    $order = fpMakeOrder($seed);
    $orderId = $order->getId()->getValueAsString();

    /** @var FakeFrontpadClient $fake */
    $fake = app(FrontpadClientInterface::class);
    $fake->willSucceed('900777', 'B-9');

    app()->call([new SendOrderToFrontpadJob($orderId), 'handle']);
    app()->call([new SendOrderToFrontpadJob($orderId), 'handle']);

    expect($fake->calls)->toHaveCount(1);
});

it('leaves the number null and clears the semaphore on a frontpad failure', function () {
    $seed = fpSeed();
    $order = fpMakeOrder($seed);
    $orderId = $order->getId()->getValueAsString();

    /** @var FakeFrontpadClient $fake */
    $fake = app(FrontpadClientInterface::class);
    $fake->willFail('some_error');

    expect(fn () => app()->call([new SendOrderToFrontpadJob($orderId), 'handle']))
        ->toThrow(RuntimeException::class);

    $reloaded = app(OrderRepositoryInterface::class)->find(OrderId::fromString($orderId));

    expect($reloaded->getFrontpadNumber())->toBeNull()
        ->and($reloaded->getFrontpadId())->toBeNull()
        ->and($reloaded->isFrontpadSending())->toBeFalse();
});

const FP_WFP_ACCOUNT = 'fp_merch';
const FP_WFP_SECRET = 'fp_secret';

/**
 * A full storefront (with a delivery zone and both payment methods) so the HTTP
 * checkout endpoint can drive the real order flow end-to-end.
 */
function fpStore(): object
{
    $shop = ShopCrmContext::create(
        name: ShopName::fromString('FP Store'),
        type: ShopType::Web,
        domain: ShopDomain::fromString('fpstore.example.com'),
        languages: ShopLanguages::fromArray(['uk']),
        authMethods: ShopAuthMethods::fromArray(['phone_otp']),
        isActive: IsActive::fromBool(true),
    )->getShop();
    app(ShopRepositoryInterface::class)->save($shop);

    $region = Region::create(
        shopId: $shop->getId(),
        name: TranslatableString::fromArray(['uk' => 'Центр']),
        isActive: IsActive::fromBool(true),
        sortOrder: RegionSort::fromInt(0),
    );
    app(RegionRepositoryInterface::class)->save($region);

    $kitchen = Kitchen::create(
        regionId: $region->getId(),
        name: KitchenName::fromString('Кухня'),
        frontpadAffiliate: null,
        frontpadPoint: null,
        glovoStoreId: null,
        address: null,
        coordinates: null,
        isActive: IsActive::fromBool(true),
    );
    app(KitchenRepositoryInterface::class)->save($kitchen);

    $zone = Zone::create(
        kitchenId: $kitchen->getId(),
        name: ZoneName::fromString('Зона 1'),
        color: null,
        paths: ZonePaths::fromArray([[
            ['lat' => 49.9, 'lng' => 29.9],
            ['lat' => 49.9, 'lng' => 30.1],
            ['lat' => 50.1, 'lng' => 30.1],
            ['lat' => 50.1, 'lng' => 29.9],
        ]]),
        deliveryPrice: ZoneCents::fromInt(3000),
        minOrderAmount: ZoneCents::fromInt(5000),
        freeDeliveryFrom: ZoneCents::fromInt(100000),
        isActive: IsActive::fromBool(true),
    );
    app(ZoneRepositoryInterface::class)->save($zone);

    $cash = PaymentMethod::create(
        regionId: $region->getId(),
        name: TranslatableString::fromArray(['uk' => 'Готівка']),
        type: PaymentMethodType::Cash,
        checkboxPaymentType: CheckboxPaymentType::fromString('CASH'),
        wayforpayConfig: null,
        isActive: IsActive::fromBool(true),
        sortOrder: PaySort::fromInt(0),
    );
    app(PaymentMethodRepositoryInterface::class)->save($cash);

    $wfp = PaymentMethod::create(
        regionId: $region->getId(),
        name: TranslatableString::fromArray(['uk' => 'Картка онлайн']),
        type: PaymentMethodType::Wayforpay,
        checkboxPaymentType: CheckboxPaymentType::fromString('CASHLESS'),
        wayforpayConfig: new WayforpayConfig(FP_WFP_ACCOUNT, FP_WFP_SECRET),
        isActive: IsActive::fromBool(true),
        sortOrder: PaySort::fromInt(1),
    );
    app(PaymentMethodRepositoryInterface::class)->save($wfp);

    $category = Category::create(
        regionId: $region->getId(),
        name: TranslatableString::fromArray(['uk' => 'Піца']),
        isActive: CatalogActive::fromBool(true),
        sortOrder: CatalogSort::fromInt(0),
    );
    app(CategoryRepositoryInterface::class)->save($category);

    $product = Product::create(
        regionId: $region->getId(),
        categoryId: $category->getId(),
        name: TranslatableString::fromArray(['uk' => 'Маргарита']),
        description: null,
        isActive: CatalogActive::fromBool(true),
        sortOrder: CatalogSort::fromInt(0),
        tagIds: [],
        ingredientIds: [],
        optionIds: [],
    );
    app(ProductRepositoryInterface::class)->save($product);

    $variation = ProductVariation::create(
        productId: $product->getId(),
        frontpadId: null,
        externalCodes: null,
        price: CatalogCents::fromInt(10000),
        weight: null,
        quantity: null,
        isActive: CatalogActive::fromBool(true),
        sortOrder: CatalogSort::fromInt(0),
    );
    app(ProductVariationRepositoryInterface::class)->save($variation);

    return (object) [
        'host' => 'api.fpstore.example.com',
        'shopId' => $shop->getId()->getValueAsString(),
        'cashId' => $cash->getId()->getValueAsString(),
        'wfpId' => $wfp->getId()->getValueAsString(),
        'variationId' => $variation->getId()->getValueAsString(),
    ];
}

// --- Trigger ---------------------------------------------------------------

it('queues the frontpad send for a cash order but not for an unpaid wayforpay order', function () {
    Queue::fake();
    $seed = fpStore();
    $host = $seed->host;

    // Cash → order is born paid → job queued.
    $this->postJson('http://'.$host.'/api/web/checkout', [
        'positions' => [['variation_id' => $seed->variationId, 'quantity' => 1]],
        'delivery_type' => 'now',
        'payment_method_id' => $seed->cashId,
        'lat' => 50.0,
        'lng' => 30.0,
        'customer_phone' => '+380670000010',
    ])->assertStatus(201);

    Queue::assertPushed(SendOrderToFrontpadJob::class, 1);

    // WayForPay → order is processing (unpaid) → no job.
    $this->postJson('http://'.$host.'/api/web/checkout', [
        'positions' => [['variation_id' => $seed->variationId, 'quantity' => 1]],
        'delivery_type' => 'now',
        'payment_method_id' => $seed->wfpId,
        'lat' => 50.0,
        'lng' => 30.0,
        'customer_phone' => '+380670000011',
    ])->assertStatus(201);

    // Still exactly one push (the cash order), the wayforpay one did not queue.
    Queue::assertPushed(SendOrderToFrontpadJob::class, 1);
});

it('queues the frontpad send once a wayforpay order settles via the webhook', function () {
    Queue::fake();
    $seed = fpStore();
    $host = $seed->host;

    $checkout = $this->postJson('http://'.$host.'/api/web/checkout', [
        'positions' => [['variation_id' => $seed->variationId, 'quantity' => 1]],
        'delivery_type' => 'now',
        'payment_method_id' => $seed->wfpId,
        'lat' => 50.0,
        'lng' => 30.0,
        'customer_phone' => '+380670000030',
    ])->assertStatus(201);

    $orderId = $checkout->json('result.order.id');

    Queue::assertPushed(SendOrderToFrontpadJob::class, 0);

    $payload = [
        'merchantAccount' => FP_WFP_ACCOUNT,
        'orderReference' => $orderId,
        'amount' => '130.00',
        'currency' => 'UAH',
        'authCode' => '123456',
        'cardPan' => '44****1234',
        'transactionStatus' => 'Approved',
        'reasonCode' => '1100',
    ];
    $payload['merchantSignature'] = hash_hmac('md5', implode(';', [
        $payload['merchantAccount'], $payload['orderReference'], $payload['amount'],
        $payload['currency'], $payload['authCode'], $payload['cardPan'],
        $payload['transactionStatus'], $payload['reasonCode'],
    ]), FP_WFP_SECRET);

    $this->postJson('http://'.$host.'/api/callback/wayforpay/'.$seed->shopId, $payload)->assertOk();

    Queue::assertPushed(SendOrderToFrontpadJob::class, 1);
});

// --- Callback --------------------------------------------------------------

it('records the frontpad status code from the callback', function () {
    $seed = fpSeed();
    $order = fpMakeOrder($seed);

    $order->markFrontpadSent('900321', 'C-1');
    app(OrderRepositoryInterface::class)->save($order);

    $this->postJson('/api/callback/frontpad', ['order_id' => '900321', 'status' => '7'])
        ->assertOk()
        ->assertJsonPath('result', 'success');

    $row = OrderModel::query()->find($order->getId()->getValueAsBinary());

    expect($row->last_frontpad_code)->toBe('7');
});

it('answers 200 for an unknown frontpad order id', function () {
    $this->postJson('/api/callback/frontpad', ['order_id' => 'does-not-exist', 'status' => '3'])
        ->assertOk();
});

it('broadcasts the frontpad status change from the callback', function () {
    Event::fake([OrderBroadcast::class]);

    $seed = fpSeed();
    $order = fpMakeOrder($seed);
    $order->markFrontpadSent('900654', 'D-2');
    app(OrderRepositoryInterface::class)->save($order);

    $this->postJson('/api/callback/frontpad', ['order_id' => '900654', 'status' => '9'])->assertOk();

    Event::assertDispatched(OrderBroadcast::class, fn (OrderBroadcast $e) => $e->type === 'updated');
});

// --- Retry command ---------------------------------------------------------

it('re-dispatches stuck paid orders and skips already-sent ones', function () {
    Queue::fake();
    $seed = fpSeed();

    fpMakeOrder($seed); // stuck: paid, no frontpad number, not sending

    $sent = fpMakeOrder($seed);
    $sent->markFrontpadSent('900999', 'E-1');
    app(OrderRepositoryInterface::class)->save($sent);

    // Age both orders so they clear the "older than X minutes" threshold.
    OrderModel::query()->update(['created_at' => now()->subMinutes(30)]);

    $this->artisan('orders:retry-frontpad', ['--minutes' => 5])->assertSuccessful();

    Queue::assertPushed(SendOrderToFrontpadJob::class, 1);
});

// --- Broadcast on creation -------------------------------------------------

it('broadcasts an order created event to the board on checkout', function () {
    Event::fake([OrderBroadcast::class]);
    $seed = fpStore();

    $this->postJson('http://'.$seed->host.'/api/web/checkout', [
        'positions' => [['variation_id' => $seed->variationId, 'quantity' => 1]],
        'delivery_type' => 'now',
        'payment_method_id' => $seed->cashId,
        'lat' => 50.0,
        'lng' => 30.0,
        'customer_phone' => '+380670000044',
    ])->assertStatus(201);

    Event::assertDispatched(OrderBroadcast::class, fn (OrderBroadcast $e) => $e->type === 'created');
});
