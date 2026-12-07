<?php

declare(strict_types=1);

use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Repositories\Category\CategoryRepositoryInterface;
use App\Application\Interfaces\Repositories\FiscalCondition\FiscalConditionRepositoryInterface;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Repositories\OrderReceipt\OrderReceiptRepositoryInterface;
use App\Application\Interfaces\Repositories\PaymentMethod\PaymentMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\CheckboxClientInterface;
use App\Application\Interfaces\Services\SmsSenderInterface;
use App\Application\Interfaces\Services\SystemSettingsInterface;
use App\Application\Services\Fiscal\FiscalizationService;
use App\Domain\Catalog\Entities\Category\Category;
use App\Domain\Catalog\Entities\Product\Product;
use App\Domain\Catalog\Entities\ProductVariation\ProductVariation;
use App\Domain\Catalog\ValueObjects\Cents as CatalogCents;
use App\Domain\Catalog\ValueObjects\IsActive as CatalogActive;
use App\Domain\Catalog\ValueObjects\SortOrder as CatalogSort;
use App\Domain\Fiscal\Entities\CashRegister\CashRegister;
use App\Domain\Fiscal\Entities\FiscalCondition\FiscalCondition;
use App\Domain\Fiscal\Entities\OrderReceipt\Enums\ReceiptType;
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
use App\Domain\ShopManagement\Entities\Kitchen\Kitchen;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenName;
use App\Domain\ShopManagement\Entities\PaymentMethod\Enums\PaymentMethodType;
use App\Domain\ShopManagement\Entities\PaymentMethod\PaymentMethod;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\CheckboxPaymentType;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\SortOrder as PaySort;
use App\Domain\ShopManagement\Entities\Region\Region;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\SortOrder as RegionSort;
use App\Domain\ShopManagement\Entities\Shop\Contexts\ShopCrmContext;
use App\Domain\ShopManagement\Entities\Shop\Enums\ShopType;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopAuthMethods;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopDomain;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopLanguages;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopName;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\SmtpConfig;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Infrastructure\Jobs\Checkbox\DepositJob;
use App\Infrastructure\Jobs\Checkbox\OpenShiftJob;
use App\Infrastructure\Jobs\Checkbox\SignReceiptJob;
use App\Infrastructure\Jobs\Notifications\NotifyReceiptJob;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Infrastructure\Services\Checkbox\FakeCheckboxClient;
use App\Shared\ValueObjects\TranslatableString;
use Illuminate\Support\Facades\Queue;

function fiscalSeed(array $opts = []): object
{
    $shop = ShopCrmContext::create(
        name: ShopName::fromString('Fiscal Shop'),
        type: ShopType::Web,
        domain: ShopDomain::fromString($opts['domain'] ?? 'fiscal-pipe.example.com'),
        languages: ShopLanguages::fromArray(['uk']),
        authMethods: ShopAuthMethods::fromArray(['phone_otp']),
        isActive: IsActive::fromBool(true),
        smtpConfig: ($opts['withSmtp'] ?? false) ? new SmtpConfig(
            host: 'smtp.example.com',
            port: 587,
            username: 'u',
            password: 'p',
            encryption: 'tls',
            fromAddress: 'shop@example.com',
            fromName: 'Shop',
        ) : null,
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

    $register = CashRegister::create(
        name: 'Каса',
        checkboxConfig: ['login' => 'c', 'password' => 'p', 'license_key' => 'LIC'],
        isProduction: false,
        enableCash: $opts['enableCash'] ?? false,
        enableEmailNotification: $opts['enableEmail'] ?? true,
        enableSmsNotification: $opts['enableSms'] ?? true,
        privat24Config: null,
        shopId: $shop->getId(),
        isActive: true,
    );
    app(CashRegisterRepositoryInterface::class)->save($register);

    return (object) [
        'shop' => $shop,
        'region' => $region,
        'kitchen' => $kitchen,
        'cash' => $cash,
        'product' => $product,
        'variation' => $variation,
        'register' => $register,
    ];
}

function fiscalCondition(object $seed, array $opts = []): FiscalCondition
{
    $condition = FiscalCondition::create(
        shopId: $seed->shop->getId(),
        paymentType: $opts['paymentType'] ?? 'cash',
        frontpadStatus: $opts['status'] ?? '3',
        onlyIfNeedClient: $opts['onlyIfNeedClient'] ?? false,
        cashRegisterId: $seed->register->getId(),
    );
    app(FiscalConditionRepositoryInterface::class)->save($condition);

    return $condition;
}

function fiscalOrder(object $seed, array $opts = []): Order
{
    $order = OrderContext::place(
        shopId: $seed->shop->getId(),
        regionId: $seed->region->getId(),
        zoneId: null,
        kitchenId: $seed->kitchen->getId(),
        clientId: null,
        customer: new OrderCustomer($opts['phone'] ?? '+380670000099', 'Олег', $opts['email'] ?? null),
        geo: new OrderGeo(50.0, 30.0),
        address: new OrderAddress(null, 'вул. Хрещатик', '10', '5', '2', null, '3', null),
        delivery: new OrderDelivery(DeliveryType::Now, null, null),
        payment: new OrderPayment($seed->cash->getId(), $opts['paymentCode'] ?? 'cash', 'Готівка'),
        totals: new OrderTotals(
            Cents::fromInt(20000),
            Cents::fromInt(1500),
            Cents::fromInt(3000),
            Cents::fromInt(0),
            Cents::fromInt(0),
            Cents::fromInt(21500),
        ),
        paymentStatus: PaymentStatus::Success,
        needReceipt: $opts['needReceipt'] ?? false,
        autoConfirm: false,
        personCount: 1,
        products: [
            OrderProduct::create(
                productVariationId: $seed->variation->getId(),
                productId: $seed->product->getId(),
                name: 'Маргарита',
                unitPrice: Cents::fromInt(10000),
                quantity: 2,
                total: Cents::fromInt(20000),
                discountAmount: Cents::fromInt(0),
                discountSource: OrderDiscountSource::None,
                discountSourceId: null,
            ),
        ],
    )->getOrder();

    app(OrderRepositoryInterface::class)->save($order);

    // Mark as accepted by Frontpad on a second save (matches the create/update
    // split in the order repository, which only persists frontpad fields on
    // update).
    $order->markFrontpadSent($opts['frontpadId'] ?? '900321', 'C-1');
    app(OrderRepositoryInterface::class)->save($order);

    return $order;
}

function fiscalReceiptsFor(Order $order): array
{
    return app(OrderReceiptRepositoryInterface::class)->forOrder($order->getId());
}

// --- Trigger / condition matching ------------------------------------------

it('creates a sell receipt from the frontpad callback when a condition matches', function () {
    $seed = fiscalSeed();
    fiscalCondition($seed);
    $order = fiscalOrder($seed, ['frontpadId' => '900321']);

    $this->postJson('/api/callback/frontpad', ['order_id' => '900321', 'status' => '3'])->assertOk();

    $receipts = fiscalReceiptsFor($order);
    expect($receipts)->toHaveCount(1)
        ->and($receipts[0]->getType())->toBe(ReceiptType::Sell)
        ->and($receipts[0]->isSigned())->toBeFalse();
});

it('does not create a receipt for a test phone', function () {
    $seed = fiscalSeed();
    fiscalCondition($seed);
    $order = fiscalOrder($seed, ['frontpadId' => '900322', 'phone' => '380000000000']);

    $this->postJson('/api/callback/frontpad', ['order_id' => '900322', 'status' => '3'])->assertOk();

    expect(fiscalReceiptsFor($order))->toBeEmpty();
});

it('skips fiscalization when only_if_need_client is set and the order does not need a receipt', function () {
    $seed = fiscalSeed();
    fiscalCondition($seed, ['onlyIfNeedClient' => true]);
    $order = fiscalOrder($seed, ['frontpadId' => '900323', 'needReceipt' => false]);

    $this->postJson('/api/callback/frontpad', ['order_id' => '900323', 'status' => '3'])->assertOk();

    expect(fiscalReceiptsFor($order))->toBeEmpty();
});

// --- Sign job --------------------------------------------------------------

it('signs a receipt when the shift is opened and stores the uid', function () {
    $seed = fiscalSeed();
    fiscalCondition($seed);
    $order = fiscalOrder($seed);
    $receipt = app(FiscalizationService::class)->fiscalizeFromCallback($order, '3');

    /** @var FakeCheckboxClient $fake */
    $fake = app(CheckboxClientInterface::class);
    $fake->setShiftStatus('OPENED');

    app()->call([new SignReceiptJob($receipt->getId()->getValueAsString()), 'handle']);

    $reloaded = app(OrderReceiptRepositoryInterface::class)->find($receipt->getId());
    expect($reloaded->isSigned())->toBeTrue()
        ->and($reloaded->getReceiptUid())->not->toBeNull()
        ->and($fake->signedReceipts)->toHaveCount(1);
});

it('does not sign twice for the same receipt', function () {
    $seed = fiscalSeed();
    fiscalCondition($seed);
    $order = fiscalOrder($seed);
    $receipt = app(FiscalizationService::class)->fiscalizeFromCallback($order, '3');

    /** @var FakeCheckboxClient $fake */
    $fake = app(CheckboxClientInterface::class);
    $fake->setShiftStatus('OPENED');

    $id = $receipt->getId()->getValueAsString();
    app()->call([new SignReceiptJob($id), 'handle']);
    app()->call([new SignReceiptJob($id), 'handle']);

    expect($fake->signedReceipts)->toHaveCount(1);
});

it('does not sign inside the closing window', function () {
    $seed = fiscalSeed();
    fiscalCondition($seed);
    $order = fiscalOrder($seed);
    $receipt = app(FiscalizationService::class)->fiscalizeFromCallback($order, '3');

    // Force an always-open window.
    $settings = app(SystemSettingsInterface::class);
    $settings->set('checkbox.close_window_from', '00:00');
    $settings->set('checkbox.close_window_to', '23:59');

    /** @var FakeCheckboxClient $fake */
    $fake = app(CheckboxClientInterface::class);
    $fake->setShiftStatus('OPENED');

    app()->call([new SignReceiptJob($receipt->getId()->getValueAsString()), 'handle']);

    expect(app(OrderReceiptRepositoryInterface::class)->find($receipt->getId())->isSigned())->toBeFalse()
        ->and($fake->signedReceipts)->toBeEmpty();
});

it('sign job triggers the notification for the first signed receipt of an order', function () {
    Queue::fake();
    $seed = fiscalSeed(['withSmtp' => true]);
    fiscalCondition($seed);
    $order = fiscalOrder($seed, ['needReceipt' => true]);
    $receipt = app(FiscalizationService::class)->fiscalizeFromCallback($order, '3');

    app(CheckboxClientInterface::class)->setShiftStatus('OPENED');
    app()->call([new SignReceiptJob($receipt->getId()->getValueAsString()), 'handle']);

    Queue::assertPushed(NotifyReceiptJob::class, 1);
});

// --- Command: dispatch / open shift ----------------------------------------

it('command dispatches a sign job per receipt when the shift is open', function () {
    Queue::fake();
    $seed = fiscalSeed();
    fiscalCondition($seed);
    $order = fiscalOrder($seed);
    app(FiscalizationService::class)->fiscalizeFromCallback($order, '3');

    app(CheckboxClientInterface::class)->setShiftStatus('OPENED');

    $this->artisan('checkbox:sign-receipts')->assertSuccessful();

    Queue::assertPushed(SignReceiptJob::class, 1);
    Queue::assertNotPushed(OpenShiftJob::class);
});

it('command opens the shift when it is closed', function () {
    Queue::fake();
    $seed = fiscalSeed();
    fiscalCondition($seed);
    $order = fiscalOrder($seed);
    app(FiscalizationService::class)->fiscalizeFromCallback($order, '3');

    app(CheckboxClientInterface::class)->setShiftStatus('CLOSED');

    $this->artisan('checkbox:sign-receipts')->assertSuccessful();

    Queue::assertPushed(OpenShiftJob::class, 1);
    Queue::assertNotPushed(SignReceiptJob::class);
});

// --- Deposit / close -------------------------------------------------------

it('open shift job queues a deposit for a cash register', function () {
    Queue::fake();
    $seed = fiscalSeed(['enableCash' => true]);

    app(CheckboxClientInterface::class)->setShiftStatus('CLOSED');
    app()->call([new OpenShiftJob($seed->register->getId()->getValueAsString()), 'handle']);

    Queue::assertPushed(DepositJob::class, 1);
});

it('deposit job seeds the drawer with the configured amount', function () {
    $seed = fiscalSeed(['enableCash' => true]);

    /** @var FakeCheckboxClient $fake */
    $fake = app(CheckboxClientInterface::class);
    app()->call([new DepositJob($seed->register->getId()->getValueAsString()), 'handle']);

    expect($fake->serviceReceipts)->toBe([100000]);
});

it('closes an open shift with an incasation when the balance is positive', function () {
    $seed = fiscalSeed();

    /** @var FakeCheckboxClient $fake */
    $fake = app(CheckboxClientInterface::class);
    $fake->setShiftStatus('OPENED')->setBalance(5000);

    $this->artisan('checkbox:close-shifts')->assertSuccessful();

    expect($fake->serviceReceipts)->toBe([-5000])
        ->and($fake->shiftsClosed)->toBe(1);
});

// --- Notifications ---------------------------------------------------------

it('notifies by email when the order has an email and smtp is configured', function () {
    $seed = fiscalSeed(['withSmtp' => true, 'enableEmail' => true]);
    fiscalCondition($seed);
    $order = fiscalOrder($seed, ['needReceipt' => true, 'email' => 'client@example.com']);
    $receipt = app(FiscalizationService::class)->fiscalizeFromCallback($order, '3');
    $receipt->markSigned('RCPT-1');
    app(OrderReceiptRepositoryInterface::class)->save($receipt);

    app()->call([new NotifyReceiptJob($receipt->getId()->getValueAsString()), 'handle']);

    $reloaded = app(OrderReceiptRepositoryInterface::class)->find($receipt->getId());
    expect($reloaded->getReceiptSentViaEmailAt())->not->toBeNull()
        ->and($reloaded->getReceiptSentViaSmsAt())->toBeNull();
});

it('falls back to sms with the receipt page url when there is no email', function () {
    $spy = new class implements SmsSenderInterface
    {
        /** @var list<array{phone: string, message: string}> */
        public array $messages = [];

        public function send(string $phone, string $message): void
        {
            $this->messages[] = ['phone' => $phone, 'message' => $message];
        }
    };
    app()->instance(SmsSenderInterface::class, $spy);

    $seed = fiscalSeed(['domain' => 'sms-shop.example.com', 'enableSms' => true]);
    fiscalCondition($seed);
    $order = fiscalOrder($seed, ['needReceipt' => true]);
    $receipt = app(FiscalizationService::class)->fiscalizeFromCallback($order, '3');
    $receipt->markSigned('RCPT-9');
    app(OrderReceiptRepositoryInterface::class)->save($receipt);

    app()->call([new NotifyReceiptJob($receipt->getId()->getValueAsString()), 'handle']);

    expect($spy->messages)->toHaveCount(1)
        ->and($spy->messages[0]['message'])->toContain('/receipts/RCPT-9')
        ->and($spy->messages[0]['message'])->toContain('sms-shop.example.com');
});

// --- Return ----------------------------------------------------------------

it('signs a return receipt with is_return set on the goods', function () {
    $seed = fiscalSeed();
    fiscalCondition($seed);
    $order = fiscalOrder($seed);

    // A signed sell receipt to reverse.
    $sell = app(FiscalizationService::class)->fiscalizeFromCallback($order, '3');
    $sell->markSigned('SELL-1');
    app(OrderReceiptRepositoryInterface::class)->save($sell);

    $return = app(FiscalizationService::class)->createReturn($order);
    expect($return)->not->toBeNull()
        ->and($return->getType())->toBe(ReceiptType::Return);

    /** @var FakeCheckboxClient $fake */
    $fake = app(CheckboxClientInterface::class);
    $fake->setShiftStatus('OPENED');
    app()->call([new SignReceiptJob($return->getId()->getValueAsString()), 'handle']);

    $lastBody = end($fake->signedReceipts);
    expect($lastBody['goods'][0]['is_return'])->toBeTrue();
});

it('exposes the crm return-receipt endpoint', function () {
    $admin = User::factory()->admin()->create();
    $seed = fiscalSeed(['domain' => 'return-crm.example.com']);
    fiscalCondition($seed);
    $order = fiscalOrder($seed);
    $sell = app(FiscalizationService::class)->fiscalizeFromCallback($order, '3');
    $sell->markSigned('SELL-CRM');
    app(OrderReceiptRepositoryInterface::class)->save($sell);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/orders/'.$order->getId()->getValueAsString().'/return-receipt')
        ->assertStatus(201)
        ->assertJsonPath('result.type', 'return');
});

// --- Public receipt page ---------------------------------------------------

it('serves the public receipt page for the owning shop and 404s for another', function () {
    $seed = fiscalSeed(['domain' => 'receiptpage.example.com']);
    fiscalCondition($seed);
    $order = fiscalOrder($seed);
    $receipt = app(FiscalizationService::class)->fiscalizeFromCallback($order, '3');
    $receipt->markSigned('RCPT-PAGE');
    app(OrderReceiptRepositoryInterface::class)->save($receipt);

    $this->getJson('http://api.receiptpage.example.com/api/web/receipts/RCPT-PAGE')
        ->assertOk()
        ->assertJsonPath('result.uid', 'RCPT-PAGE')
        ->assertJsonPath('result.html', fn ($html) => str_contains((string) $html, 'RCPT-PAGE'));

    // Another shop's host cannot see this receipt.
    fiscalSeed(['domain' => 'otherpage.example.com']);
    $this->getJson('http://api.otherpage.example.com/api/web/receipts/RCPT-PAGE')
        ->assertNotFound();
});
