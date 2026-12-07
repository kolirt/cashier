<?php

declare(strict_types=1);

use App\Application\Interfaces\Repositories\BalanceType\BalanceTypeRepositoryInterface;
use App\Application\Interfaces\Repositories\Category\CategoryRepositoryInterface;
use App\Application\Interfaces\Repositories\Certificate\CertificateRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientBalance\ClientBalanceRepositoryInterface;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\PaymentMethod\PaymentMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Application\Interfaces\Repositories\Promocode\PromocodeRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Repositories\Zone\ZoneRepositoryInterface;
use App\Domain\Catalog\Entities\Category\Category;
use App\Domain\Catalog\Entities\Product\Product;
use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Catalog\Entities\ProductVariation\ProductVariation;
use App\Domain\Catalog\ValueObjects\Cents as CatalogCents;
use App\Domain\Catalog\ValueObjects\IsActive as CatalogActive;
use App\Domain\Catalog\ValueObjects\SortOrder as CatalogSort;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Loyalty\Entities\BalanceType\BalanceType;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeCode;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeId;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\OrderRewardPercent;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\WithdrawRate;
use App\Domain\Loyalty\Entities\ClientBalance\ClientBalance;
use App\Domain\Promo\Entities\Certificate\Contexts\CertificateCrmContext;
use App\Domain\Promo\Entities\Promocode\Enums\PromocodeType;
use App\Domain\Promo\Entities\Promocode\Promocode;
use App\Domain\Promo\ValueObjects\Cents as PromoCents;
use App\Domain\Promo\ValueObjects\CertificateCode;
use App\Domain\Promo\ValueObjects\Flag;
use App\Domain\Promo\ValueObjects\IsActive as PromoActive;
use App\Domain\Promo\ValueObjects\Percent;
use App\Domain\Promo\ValueObjects\PromocodeCode;
use App\Domain\ShopManagement\Entities\Kitchen\Kitchen;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenName;
use App\Domain\ShopManagement\Entities\PaymentMethod\Enums\PaymentMethodType;
use App\Domain\ShopManagement\Entities\PaymentMethod\PaymentMethod;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\CheckboxPaymentType;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\SortOrder as PaySort;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\WayforpayConfig;
use App\Domain\ShopManagement\Entities\Region\Region;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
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
use App\Infrastructure\Persistence\Eloquent\Models\ClientMessageModel;
use App\Infrastructure\Persistence\Eloquent\Models\ClientModel;
use App\Shared\ValueObjects\TranslatableString;
use App\Shared\ValueObjects\Ulid;

const WFP_ACCOUNT = 'merch_test';
const WFP_SECRET = 'wfp_secret';

function seedStorefront(array $options = []): object
{
    $authMethods = $options['auth_methods'] ?? ['phone_otp', 'email_password'];
    $minOrder = $options['min_order'] ?? 5000;

    $shop = ShopCrmContext::create(
        name: ShopName::fromString('Checkout Shop'),
        type: ShopType::Web,
        domain: ShopDomain::fromString('checkout.example.com'),
        languages: ShopLanguages::fromArray(['uk']),
        authMethods: ShopAuthMethods::fromArray($authMethods),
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
        name: KitchenName::fromString('Головна кухня'),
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
        minOrderAmount: ZoneCents::fromInt($minOrder),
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
        wayforpayConfig: new WayforpayConfig(WFP_ACCOUNT, WFP_SECRET),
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

    $balanceType = BalanceType::create(
        regionId: $region->getId(),
        name: TranslatableString::fromArray(['uk' => 'Бонуси']),
        code: BalanceTypeCode::fromString('bonus'),
        orderRewardPercent: OrderRewardPercent::fromInt(10),
        withdrawRate: WithdrawRate::fromInt(1),
        isActive: IsActive::fromBool(true),
    );
    app(BalanceTypeRepositoryInterface::class)->save($balanceType);

    return (object) [
        'shopId' => $shop->getId()->getValueAsString(),
        'regionId' => $region->getId()->getValueAsString(),
        'cashId' => $cash->getId()->getValueAsString(),
        'wfpId' => $wfp->getId()->getValueAsString(),
        'productId' => $product->getId()->getValueAsString(),
        'variationId' => $variation->getId()->getValueAsString(),
        'balanceTypeId' => $balanceType->getId()->getValueAsString(),
    ];
}

function seedPromocode(string $regionId, string $productId): void
{
    $promocode = Promocode::create(
        regionId: RegionId::fromString($regionId),
        code: PromocodeCode::fromString('SAVE10'),
        type: PromocodeType::ProductDiscount,
        percent: Percent::fromInt(10),
        amount: null,
        canUsedWithPromotions: Flag::fromBool(false),
        isUsedOnce: Flag::fromBool(false),
        isPersonal: Flag::fromBool(false),
        firstOrderOnly: Flag::fromBool(false),
        minOrderAmount: null,
        maxDiscount: null,
        limit: null,
        startedAt: null,
        expiredAt: null,
        productIds: [ProductId::fromString($productId)],
        categoryIds: [],
        isActive: PromoActive::fromBool(true),
    );
    app(PromocodeRepositoryInterface::class)->save($promocode);
}

function seedCertificate(string $regionId, int $nominal, ?string $clientId = null): void
{
    $certificate = CertificateCrmContext::create(
        regionId: RegionId::fromString($regionId),
        clientId: is_null($clientId) ? null : ClientId::fromString($clientId),
        code: CertificateCode::fromString('GIFT'),
        nominal: PromoCents::fromInt($nominal),
        expiresAt: null,
    )->getCertificate();
    app(CertificateRepositoryInterface::class)->save($certificate);
}

function registerClient(mixed $test, string $host): string
{
    return $test->postJson('http://'.$host.'/api/web/auth/register', [
        'method' => 'email_password',
        'email' => 'buyer@example.com',
        'password' => 'secret123',
    ])
        ->assertStatus(201)
        ->json('result.id');
}

function creditBonus(string $clientId, string $balanceTypeId, int $amount): void
{
    $balance = ClientBalance::open(ClientId::fromString($clientId), BalanceTypeId::fromString($balanceTypeId));
    $balance->credit(PromoCents::fromInt($amount));
    app(ClientBalanceRepositoryInterface::class)->save($balance);
}

// --- Host resolution -------------------------------------------------------

it('resolves the shop from the api. host and 404s an unknown host', function () {
    seedStorefront();

    $this->getJson('http://'.'api.checkout.example.com'.'/api/web/config')
        ->assertOk()
        ->assertJsonPath('result.name', 'Checkout Shop');

    $this->getJson('http://'.'api.unknown.example.com'.'/api/web/config')
        ->assertStatus(404);
});

it('exposes public config with auth methods and payment methods', function () {
    $seed = seedStorefront();

    $this->getJson('http://'.'checkout.example.com'.'/api/web/config')
        ->assertOk()
        ->assertJsonPath('result.default_language', 'uk')
        ->assertJsonPath('result.auth_methods', ['phone_otp', 'email_password'])
        ->assertJsonPath('result.regions.0.id', $seed->regionId);
});

// --- Registration & login --------------------------------------------------

it('registers and logs in a client via email and password', function () {
    seedStorefront();
    $host = 'api.checkout.example.com';

    registerClient($this, $host);

    $this->postJson('http://'.$host.'/api/web/auth/login', [
        'method' => 'email_password',
        'email' => 'buyer@example.com',
        'password' => 'secret123',
    ])
        ->assertOk()
        ->assertJsonPath('result.email', 'buyer@example.com');

    $this->postJson('http://'.$host.'/api/web/auth/login', [
        'method' => 'email_password',
        'email' => 'buyer@example.com',
        'password' => 'wrong',
    ])
        ->assertStatus(422);
});

it('rejects registration with a method the shop does not enable', function () {
    seedStorefront(['auth_methods' => ['email_password']]);

    $this->postJson('http://'.'api.checkout.example.com'.'/api/web/auth/register', [
        'method' => 'phone_otp',
        'phone' => '+380670000001',
    ])
        ->assertStatus(400);
});

it('logs in via phone OTP after consuming the stored code', function () {
    seedStorefront();
    $host = 'api.checkout.example.com';

    $this->postJson('http://'.$host.'/api/web/auth/register', ['method' => 'phone_otp', 'phone' => '+380670000002'])
        ->assertStatus(201);

    $otp = ClientMessageModel::query()
        ->where('is_otp', true)->latest('created_at')->first()->otp_code;

    $this->postJson('http://'.$host.'/api/web/auth/login', [
        'method' => 'phone_otp',
        'phone' => '+380670000002',
        'otp' => $otp,
    ])
        ->assertOk()
        ->assertJsonPath('result.phone_verified', true);
});

// --- Checkout --------------------------------------------------------------

it('checks out a guest cash order and settles it immediately', function () {
    $seed = seedStorefront();

    $this->postJson('http://'.'api.checkout.example.com'.'/api/web/checkout', [
        'positions' => [['variation_id' => $seed->variationId, 'quantity' => 1]],
        'delivery_type' => 'now',
        'payment_method_id' => $seed->cashId,
        'lat' => 50.0,
        'lng' => 30.0,
        'customer_phone' => '+380670000010',
    ])
        ->assertStatus(201)
        ->assertJsonPath('result.order.payment_status', 'success')
        ->assertJsonPath('result.order.totals.subtotal', 10000)
        ->assertJsonPath('result.order.totals.delivery_price', 3000)
        ->assertJsonPath('result.order.totals.total', 13000)
        ->assertJsonPath('result.purchase', null);
});

it('rejects a checkout below the zone minimum with a 422', function () {
    $seed = seedStorefront(['min_order' => 20000]);

    $this->postJson('http://'.'api.checkout.example.com'.'/api/web/checkout', [
        'positions' => [['variation_id' => $seed->variationId, 'quantity' => 1]],
        'delivery_type' => 'now',
        'payment_method_id' => $seed->cashId,
        'lat' => 50.0,
        'lng' => 30.0,
        'customer_phone' => '+380670000011',
    ])
        ->assertStatus(422);
});

it('applies promocode, certificate and bonuses with per-line trace and reward', function () {
    $seed = seedStorefront();
    $host = 'api.checkout.example.com';

    $clientId = registerClient($this, $host);
    seedPromocode($seed->regionId, $seed->productId);
    seedCertificate($seed->regionId, 5000);
    creditBonus($clientId, $seed->balanceTypeId, 20000);

    $client = ClientModel::query()->find(Ulid::fromString($clientId)->getValueAsBinary());

    $response = $this->actingAs($client, 'client')
        ->postJson('http://'.$host.'/api/web/checkout', [
            'positions' => [['variation_id' => $seed->variationId, 'quantity' => 2]],
            'delivery_type' => 'now',
            'payment_method_id' => $seed->cashId,
            'lat' => 50.0,
            'lng' => 30.0,
            'promocode' => 'SAVE10',
            'certificate_code' => 'GIFT',
            'bonus_withdraw' => [['balance_type_id' => $seed->balanceTypeId, 'amount' => 3000]],
            'customer_phone' => '+380670000020',
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.order.totals.subtotal', 20000)
        ->assertJsonPath('result.order.totals.discount', 2000)
        ->assertJsonPath('result.order.totals.certificate_amount', 5000)
        ->assertJsonPath('result.order.totals.bonus_amount', 3000)
        ->assertJsonPath('result.order.totals.delivery_price', 3000)
        ->assertJsonPath('result.order.totals.total', 13000)
        ->assertJsonPath('result.order.products.0.discount_source', 'promocode')
        ->assertJsonPath('result.order.products.0.discount_amount', 2000);

    // 20000 (start) − 3000 (withdrawn) + 1300 (10% reward on 13000 total) = 18300.
    $balances = $this->actingAs($client, 'client')
        ->getJson('http://'.$host.'/api/web/account/balances')
        ->assertOk()
        ->json('result');

    expect($balances[0]['balance'])->toBe(18300);
});

// --- WayForPay -------------------------------------------------------------

it('returns a wayforpay purchase payload and settles via the webhook', function () {
    $seed = seedStorefront();
    $host = 'api.checkout.example.com';

    $clientId = registerClient($this, $host);
    $client = ClientModel::query()->find(Ulid::fromString($clientId)->getValueAsBinary());

    $checkout = $this->actingAs($client, 'client')
        ->postJson('http://'.$host.'/api/web/checkout', [
            'positions' => [['variation_id' => $seed->variationId, 'quantity' => 1]],
            'delivery_type' => 'now',
            'payment_method_id' => $seed->wfpId,
            'lat' => 50.0,
            'lng' => 30.0,
            'customer_phone' => '+380670000030',
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.order.payment_status', 'processing');

    $orderId = $checkout->json('result.order.id');
    $purchase = $checkout->json('result.purchase');

    expect($purchase)->not->toBeNull()
        ->and($purchase['orderReference'])->toBe($orderId)
        ->and($purchase['merchantSignature'])->not->toBeEmpty();

    // Simulate an approved WayForPay webhook.
    $payload = [
        'merchantAccount' => WFP_ACCOUNT,
        'orderReference' => $orderId,
        'amount' => '130.00',
        'currency' => 'UAH',
        'authCode' => '123456',
        'cardPan' => '44****1234',
        'transactionStatus' => 'Approved',
        'reasonCode' => '1100',
    ];
    $payload['merchantSignature'] = hash_hmac('md5', implode(';', [
        $payload['merchantAccount'],
        $payload['orderReference'],
        $payload['amount'],
        $payload['currency'],
        $payload['authCode'],
        $payload['cardPan'],
        $payload['transactionStatus'],
        $payload['reasonCode'],
    ]), WFP_SECRET);

    $this->postJson('http://'.$host.'/api/callback/wayforpay/'.$seed->shopId, $payload)
        ->assertOk()
        ->assertJsonPath('status', 'accept');

    $this->actingAs($client, 'client')
        ->getJson('http://'.$host.'/api/web/orders/'.$orderId)
        ->assertOk()
        ->assertJsonPath('result.payment_status', 'success');

    // Reward accrued on webhook settlement: 10% of 13000 total.
    $balances = $this->actingAs($client, 'client')
        ->getJson('http://'.$host.'/api/web/account/balances')
        ->assertOk()
        ->json('result');

    expect($balances[0]['balance'])->toBe(1300);
});
