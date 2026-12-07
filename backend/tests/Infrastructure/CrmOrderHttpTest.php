<?php

declare(strict_types=1);

use App\Application\Interfaces\Repositories\Category\CategoryRepositoryInterface;
use App\Application\Interfaces\Repositories\Grant\CrmUserGrantRepositoryInterface;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Repositories\PaymentMethod\PaymentMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Domain\Catalog\Entities\Category\Category;
use App\Domain\Catalog\Entities\Product\Product;
use App\Domain\Catalog\Entities\ProductVariation\ProductVariation;
use App\Domain\Catalog\ValueObjects\Cents as CatalogCents;
use App\Domain\Catalog\ValueObjects\IsActive as CatalogActive;
use App\Domain\Catalog\ValueObjects\SortOrder as CatalogSort;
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
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\Grant\Grant;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Domain\UserManagement\Permissions\ScopeType;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Shared\ValueObjects\TranslatableString;
use App\Shared\ValueObjects\Ulid;

/**
 * @return object{shopId: string, regionId: string, orderId: string}
 */
function crmSeedOrder(string $suffix, PaymentStatus $paymentStatus = PaymentStatus::Success): object
{
    $shop = ShopCrmContext::create(
        name: ShopName::fromString('Order Shop '.$suffix),
        type: ShopType::Web,
        domain: ShopDomain::fromString('ord'.$suffix.'.example.com'),
        languages: ShopLanguages::fromArray(['uk']),
        authMethods: ShopAuthMethods::fromArray(['phone_otp']),
        isActive: IsActive::fromBool(true),
    )->getShop();
    app(ShopRepositoryInterface::class)->save($shop);

    $region = Region::create(
        shopId: $shop->getId(),
        name: TranslatableString::fromArray(['uk' => 'Регіон '.$suffix]),
        isActive: IsActive::fromBool(true),
        sortOrder: RegionSort::fromInt(0),
    );
    app(RegionRepositoryInterface::class)->save($region);

    $kitchen = Kitchen::create(
        regionId: $region->getId(),
        name: KitchenName::fromString('Кухня '.$suffix),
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

    $order = OrderContext::place(
        shopId: $shop->getId(),
        regionId: $region->getId(),
        zoneId: null,
        kitchenId: $kitchen->getId(),
        clientId: null,
        customer: new OrderCustomer('+38067000'.$suffix.'00', 'Клієнт '.$suffix, null),
        geo: new OrderGeo(50.0, 30.0),
        address: new OrderAddress(null, 'вул. Тестова', '1', null, null, null, null, null),
        delivery: new OrderDelivery(DeliveryType::Now, null, null),
        payment: new OrderPayment($cash->getId(), 'cash', 'Готівка'),
        totals: new OrderTotals(
            Cents::fromInt(10000),
            Cents::fromInt(0),
            Cents::fromInt(3000),
            Cents::fromInt(0),
            Cents::fromInt(0),
            Cents::fromInt(13000),
        ),
        paymentStatus: $paymentStatus,
        needReceipt: false,
        autoConfirm: false,
        personCount: 1,
        products: [
            OrderProduct::create(
                productVariationId: $variation->getId(),
                productId: $product->getId(),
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
    app(OrderRepositoryInterface::class)->save($order);

    return (object) [
        'shopId' => $shop->getId()->getValueAsString(),
        'regionId' => $region->getId()->getValueAsString(),
        'orderId' => $order->getId()->getValueAsString(),
    ];
}

function grantOrdersRegionScoped(User $user, string $regionId): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Orders, PermissionAction::View, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('lists orders for an admin', function () {
    $admin = User::factory()->admin()->create();
    crmSeedOrder('a1');
    crmSeedOrder('a2');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/orders')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 2);
});

it('shows an order detail with its frontpad state and lines', function () {
    $admin = User::factory()->admin()->create();
    $seed = crmSeedOrder('d1');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/orders/'.$seed->orderId)
        ->assertOk()
        ->assertJsonPath('result.id', $seed->orderId)
        ->assertJsonPath('result.shop_id', $seed->shopId)
        ->assertJsonPath('result.payment_status', 'success')
        ->assertJsonPath('result.frontpad.sent', false)
        ->assertJsonPath('result.frontpad.number', null)
        ->assertJsonPath('result.totals.total', 13000)
        ->assertJsonPath('result.products.0.name', 'Маргарита');
});

it('filters the orders list by shop', function () {
    $admin = User::factory()->admin()->create();
    $a = crmSeedOrder('f1');
    crmSeedOrder('f2');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/orders?shop_id='.$a->shopId)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $a->orderId);
});

it('filters the orders list by payment status', function () {
    $admin = User::factory()->admin()->create();
    crmSeedOrder('p1', PaymentStatus::Success);
    crmSeedOrder('p2', PaymentStatus::Processing);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/orders?payment_status=processing')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1);
});

it('scopes the orders list to a non-admin region grant', function () {
    User::factory()->admin()->create();
    $a = crmSeedOrder('s1');
    crmSeedOrder('s2');

    $user = User::factory()->create();
    grantOrdersRegionScoped($user, $a->regionId);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/orders')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $a->orderId);
});

it('forbids order access without the orders permission', function () {
    $seed = crmSeedOrder('x1');
    $user = User::factory()->create();

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/orders/'.$seed->orderId)
        ->assertStatus(403);
});
