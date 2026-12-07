<?php

declare(strict_types=1);

use App\Application\Interfaces\Repositories\AggregatorProductMapping\AggregatorProductMappingRepositoryInterface;
use App\Application\Interfaces\Repositories\Category\CategoryRepositoryInterface;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Repositories\PaymentMethod\PaymentMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Repositories\ShopAggregatorSetting\ShopAggregatorSettingRepositoryInterface;
use App\Application\Interfaces\Services\FrontpadClientInterface;
use App\Application\Services\Frontpad\FrontpadOrderPayloadBuilder;
use App\Domain\Aggregators\Entities\AggregatorProductMapping\AggregatorProductMapping;
use App\Domain\Aggregators\Entities\ShopAggregatorSetting\ShopAggregatorSetting;
use App\Domain\Aggregators\Enums\AggregatorType;
use App\Domain\Aggregators\ValueObjects\ExternalCode;
use App\Domain\Aggregators\ValueObjects\FrontpadCode;
use App\Domain\Catalog\Entities\Category\Category;
use App\Domain\Catalog\Entities\Product\Product;
use App\Domain\Catalog\Entities\ProductVariation\ProductVariation;
use App\Domain\Catalog\ValueObjects\Cents as CatalogCents;
use App\Domain\Catalog\ValueObjects\FrontpadId as CatalogFrontpadId;
use App\Domain\Catalog\ValueObjects\IsActive as CatalogActive;
use App\Domain\Catalog\ValueObjects\SortOrder as CatalogSort;
use App\Domain\Ordering\Entities\Order\Enums\OrderStatus;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;
use App\Domain\ShopManagement\Entities\Kitchen\Kitchen;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\GlovoStoreId;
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
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopLanguages;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopName;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Infrastructure\Jobs\Aggregators\ProcessAggregatorOrderJob;
use App\Infrastructure\Persistence\Eloquent\Models\AggregatorIncomingOrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Services\Frontpad\FakeFrontpadClient;
use App\Shared\ValueObjects\TranslatableString;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

function glovoSeed(): object
{
    $shop = ShopCrmContext::create(
        name: ShopName::fromString('Glovo Shop'),
        type: ShopType::Glovo,
        domain: null,
        languages: ShopLanguages::fromArray(['uk']),
        authMethods: ShopAuthMethods::fromArray([]),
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
        glovoStoreId: GlovoStoreId::fromString('STORE-1'),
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
        frontpadId: CatalogFrontpadId::fromInt(777),
        externalCodes: null,
        price: CatalogCents::fromInt(10000),
        weight: null,
        quantity: null,
        isActive: CatalogActive::fromBool(true),
        sortOrder: CatalogSort::fromInt(0),
    );
    app(ProductVariationRepositoryInterface::class)->save($variation);

    // Mappings: one to an internal variation, one to a direct Frontpad code.
    $mappings = app(AggregatorProductMappingRepositoryInterface::class);
    $mappings->save(AggregatorProductMapping::create(
        aggregator: AggregatorType::Glovo,
        shopId: $shop->getId(),
        externalCode: ExternalCode::fromString('P-MAPPED'),
        productVariationId: $variation->getId(),
        frontpadCode: null,
    ));
    $mappings->save(AggregatorProductMapping::create(
        aggregator: AggregatorType::Glovo,
        shopId: $shop->getId(),
        externalCode: ExternalCode::fromString('P-DIRECT'),
        productVariationId: null,
        frontpadCode: FrontpadCode::fromString('999'),
    ));

    app(ShopAggregatorSettingRepositoryInterface::class)->save(ShopAggregatorSetting::create(
        shopId: $shop->getId(),
        deliveryCode: FrontpadCode::fromString('1820'),
        surchargeCode: FrontpadCode::fromString('2629'),
        serviceFeeCode: FrontpadCode::fromString('2630'),
        defaultProductCode: FrontpadCode::fromString('2510'),
    ));

    return (object) [
        'shop' => $shop,
        'shopId' => $shop->getId()->getValueAsString(),
        'variation' => $variation,
    ];
}

function glovoPayload(string $code = 'GLV-1'): array
{
    return [
        'order_code' => $code,
        'store_id' => 'STORE-1',
        'products' => [
            ['id' => 'P-MAPPED', 'quantity' => 2, 'price' => 10000, 'name' => 'Піца', 'attributes' => []],
            ['id' => 'P-DIRECT', 'quantity' => 1, 'price' => 5000, 'name' => 'Соус', 'attributes' => [
                ['id' => 'A-UNMAPPED', 'quantity' => 1, 'price' => 1000, 'name' => 'Додаток'],
            ]],
        ],
        'customer' => ['name' => 'Іван', 'phone_number' => '+380001112233'],
        'delivery_address' => ['label' => 'вул. Тестова 1', 'postal_code' => '01001'],
        'payment_method' => 'CASH',
        'delivery_fee' => 3000,
        'minimum_basket_surcharge' => 500,
        'service_fee' => 700,
        'total_customer_to_pay' => 20000,
        'allergy_info' => 'без цибулі',
    ];
}

// --- Webhook + transformation ---------------------------------------------

it('ingests a glovo webhook, creates an order and sends it to frontpad', function () {
    $seed = glovoSeed();

    /** @var FakeFrontpadClient $fake */
    $fake = app(FrontpadClientInterface::class);
    $fake->willSucceed('900001', 'G-1');

    $this->postJson('/api/callback/glovo/'.$seed->shopId, glovoPayload())
        ->assertOk()
        ->assertSee('OK');

    $incoming = AggregatorIncomingOrderModel::query()->first();
    expect($incoming->status->getValue())->toBe('processed')
        ->and($incoming->order_id)->not->toBeNull();

    expect(OrderModel::query()->count())->toBe(1);
    // Frontpad send fired from OrderWasCreated → confirms the pipeline ran.
    expect($fake->calls)->toHaveCount(1);
});

it('transforms glovo prices, discount and service lines correctly', function () {
    $seed = glovoSeed();

    $this->postJson('/api/callback/glovo/'.$seed->shopId, glovoPayload())->assertOk();

    $order = app(OrderRepositoryInterface::class)->find(
        OrderId::fromBinary(OrderModel::query()->first()->id),
    );

    // sum(products) = 2*10000 + 1*5000 + 1*1000 = 26000; pay 20000 → discount 6000.
    expect($order->getTotals()->subtotal->getValue())->toBe(26000)
        ->and($order->getTotals()->total->getValue())->toBe(20000)
        ->and($order->getTotals()->discount->getValue())->toBe(6000);

    // Only the variation-mapped line is a catalogue product.
    expect($order->getProducts())->toHaveCount(1);

    // Direct-code + unmapped(default) + delivery + surcharge + service fee = 5.
    $lines = $order->getAggregatorServiceLines();
    expect($lines)->toHaveCount(5);

    $codes = array_column($lines, 'code');
    expect($codes)->toContain('999', '2510', '1820', '2629', '2630');
});

it('emits the service lines into the frontpad payload', function () {
    $seed = glovoSeed();

    $this->postJson('/api/callback/glovo/'.$seed->shopId, glovoPayload())->assertOk();

    $order = app(OrderRepositoryInterface::class)->find(
        OrderId::fromBinary(OrderModel::query()->first()->id),
    );

    $payload = app(FrontpadOrderPayloadBuilder::class)->build($order);

    // Catalogue article 777 first, then every service code.
    expect($payload['product'])->toBe(['777', '999', '2510', '1820', '2629', '2630'])
        ->and($payload['product_kol'])->toBe([2, 1, 1, 1, 1, 1])
        ->and($payload['sale_amount'])->toBe('60.00')
        ->and($payload['phone'])->toBe('+380001112233');
});

// --- Idempotency -----------------------------------------------------------

it('does not create a second order for a duplicate order_code', function () {
    $seed = glovoSeed();

    $this->postJson('/api/callback/glovo/'.$seed->shopId, glovoPayload())->assertOk();
    $this->postJson('/api/callback/glovo/'.$seed->shopId, glovoPayload())->assertOk();

    expect(OrderModel::query()->count())->toBe(1)
        ->and(AggregatorIncomingOrderModel::query()->count())->toBe(1);
});

// --- Cancellation ----------------------------------------------------------

it('cancels the incoming record and the order on a cancel webhook', function () {
    $seed = glovoSeed();

    $this->postJson('/api/callback/glovo/'.$seed->shopId, glovoPayload())->assertOk();

    $cancel = glovoPayload();
    $cancel['cancel_reason'] = 'CUSTOMER_CANCELLED';

    $this->postJson('/api/callback/glovo/'.$seed->shopId, $cancel)->assertOk();

    $incoming = AggregatorIncomingOrderModel::query()->first();
    expect($incoming->status->getValue())->toBe('canceled');

    $order = app(OrderRepositoryInterface::class)->find(
        OrderId::fromBinary(OrderModel::query()->first()->id),
    );
    expect($order->getStatus())->toBe(OrderStatus::Cancelled);
});

// --- Shop resolution -------------------------------------------------------

it('returns 404 for an unknown shop', function () {
    glovoSeed();

    $this->postJson('/api/callback/glovo/'.Str::ulid()->toString(), glovoPayload())
        ->assertNotFound();
});

// --- Retry command ---------------------------------------------------------

it('re-dispatches a stuck incoming order', function () {
    Queue::fake();
    $seed = glovoSeed();

    // Webhook stores the incoming and dispatches (faked, so never processed).
    $this->postJson('/api/callback/glovo/'.$seed->shopId, glovoPayload())->assertOk();

    // Age the row past the retry threshold.
    AggregatorIncomingOrderModel::query()->update(['created_at' => now()->subMinutes(30)]);

    $this->artisan('aggregators:retry', ['--minutes' => 2])->assertSuccessful();

    // One push from the webhook + one from the retry command.
    Queue::assertPushed(ProcessAggregatorOrderJob::class, 2);
});

// --- Mapping uniqueness ----------------------------------------------------

it('enforces one mapping per aggregator, shop and external code', function () {
    $seed = glovoSeed();
    $mappings = app(AggregatorProductMappingRepositoryInterface::class);

    expect($mappings->existsByExternalCode(
        AggregatorType::Glovo,
        $seed->shop->getId(),
        ExternalCode::fromString('P-MAPPED'),
    ))->toBeTrue();

    expect(fn () => $mappings->save(AggregatorProductMapping::create(
        aggregator: AggregatorType::Glovo,
        shopId: $seed->shop->getId(),
        externalCode: ExternalCode::fromString('P-MAPPED'),
        productVariationId: null,
        frontpadCode: FrontpadCode::fromString('111'),
    )))->toThrow(UniqueConstraintViolationException::class);
});
