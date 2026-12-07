<?php

declare(strict_types=1);

use App\Application\Interfaces\Repositories\Category\CategoryRepositoryInterface;
use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Application\Interfaces\Repositories\Discount\DiscountRepositoryInterface;
use App\Application\Interfaces\Repositories\Grant\CrmUserGrantRepositoryInterface;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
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
use App\Domain\Clients\Entities\Client\Contexts\ClientCrmContext;
use App\Domain\Clients\Entities\Client\ValueObjects\BirthDate;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientEmail;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientName;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientNote;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientPhone;
use App\Domain\Promo\Entities\Discount\Discount;
use App\Domain\Promo\ValueObjects\Cents as PromoCents;
use App\Domain\Promo\ValueObjects\IsActive as PromoActive;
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
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopLanguages;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopName;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\Grant\Grant;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Domain\UserManagement\Permissions\ScopeType;
use App\Infrastructure\Jobs\Frontpad\SendOrderToFrontpadJob;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Shared\ValueObjects\TranslatableString;
use Illuminate\Support\Facades\Queue;

/**
 * @return object{shopId: string, regionId: string, cashId: string, variationId: string}
 */
function seedCallCenter(string $suffix = 'cc'): object
{
    $shop = ShopCrmContext::create(
        name: ShopName::fromString('CC Shop '.$suffix),
        type: ShopType::Web,
        domain: ShopDomain::fromString('cc'.$suffix.'.example.com'),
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

    // A fixed-price promo discount: 10000 → 8000, i.e. an automatic 2000 saving.
    $discount = Discount::create(
        regionId: $region->getId(),
        productVariationId: $variation->getId(),
        price: PromoCents::fromInt(8000),
        startAt: null,
        endAt: null,
        quantity: null,
        isActive: PromoActive::fromBool(true),
    );
    app(DiscountRepositoryInterface::class)->save($discount);

    return (object) [
        'shopId' => $shop->getId()->getValueAsString(),
        'regionId' => $region->getId()->getValueAsString(),
        'cashId' => $cash->getId()->getValueAsString(),
        'variationId' => $variation->getId()->getValueAsString(),
    ];
}

function seedCallCenterClient(string $shopId, string $phone): string
{
    $client = ClientCrmContext::create(
        shopId: ShopId::fromString($shopId),
        name: ClientName::fromOptionalString('Іван Викликаний'),
        phone: ClientPhone::fromOptionalString($phone),
        email: ClientEmail::fromOptionalString(null),
        birthDate: BirthDate::fromOptionalString(null),
        note: ClientNote::fromOptionalString(null),
        isActive: IsActive::fromBool(true),
    )->getClient();
    app(ClientRepositoryInterface::class)->save($client);

    return $client->getId()->getValueAsString();
}

function grantCallCenter(User $user): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::CallCenter, PermissionAction::View, ScopeType::All, null),
        Grant::create($id, PermissionSection::CallCenter, PermissionAction::Use, ScopeType::All, null),
    ]);
}

// --- Client card -----------------------------------------------------------

it('returns the client card for a known caller phone', function () {
    $seed = seedCallCenter();
    seedCallCenterClient($seed->shopId, '+380671112233');
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/call-center/client-card?shop_id='.$seed->shopId.'&phone=%2B380671112233')
        ->assertOk()
        ->assertJsonPath('result.phone', '+380671112233')
        ->assertJsonPath('result.client.phone', '+380671112233')
        ->assertJsonPath('result.client.name', 'Іван Викликаний');
});

it('returns a null client for an unknown caller phone', function () {
    $seed = seedCallCenter();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/call-center/client-card?shop_id='.$seed->shopId.'&phone=%2B380670000000')
        ->assertOk()
        ->assertJsonPath('result.client', null)
        ->assertJsonPath('result.phone', '+380670000000')
        ->assertJsonPath('result.orders', []);
});

// --- Cart calc -------------------------------------------------------------

it('previews the cart with the automatic fixed-price discount applied', function () {
    $seed = seedCallCenter();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/call-center/cart/calc', [
            'shop_id' => $seed->shopId,
            'items' => [['variation_id' => $seed->variationId, 'quantity' => 1]],
        ])
        ->assertOk()
        ->assertJsonPath('result.subtotal', 10000)
        ->assertJsonPath('result.discount', 2000)
        ->assertJsonPath('result.discount_source', 'fixed_price')
        ->assertJsonPath('result.total', 8000);
});

it('lets a manual discount disable the automatic candidates in the preview', function () {
    $seed = seedCallCenter();
    $admin = User::factory()->admin()->create();

    // Manual 10% (1000) is smaller than the automatic 2000, yet it wins because
    // a manual discount disables the automatic machinery entirely.
    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/call-center/cart/calc', [
            'shop_id' => $seed->shopId,
            'items' => [['variation_id' => $seed->variationId, 'quantity' => 1]],
            'manual' => ['sale' => 10],
        ])
        ->assertOk()
        ->assertJsonPath('result.discount', 1000)
        ->assertJsonPath('result.discount_source', 'manual')
        ->assertJsonPath('result.total', 9000);
});

// --- Operator order --------------------------------------------------------

it('places an operator order with a manual discount and queues the frontpad send', function () {
    Queue::fake();
    $seed = seedCallCenter();
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/call-center/orders', [
            'shop_id' => $seed->shopId,
            'items' => [['variation_id' => $seed->variationId, 'quantity' => 1]],
            'customer' => ['phone' => '+380675556677', 'first_name' => 'Оператор Клієнт'],
            'payment_method_id' => $seed->cashId,
            'delivery' => ['type' => 'now'],
            'manual' => ['sale' => 10, 'reason' => 'Постійний клієнт'],
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.payment_status', 'success')
        ->assertJsonPath('result.totals.subtotal', 10000)
        ->assertJsonPath('result.totals.discount', 1000)
        ->assertJsonPath('result.totals.total', 9000)
        ->assertJsonPath('result.manual_discount.type', 'percent')
        ->assertJsonPath('result.manual_discount.reason', 'Постійний клієнт');

    $orderId = $response->json('result.id');

    $this->assertDatabaseHas('orders', [
        'manual_discount_reason' => 'Постійний клієнт',
        'manual_discount_type' => 'percent',
    ]);

    Queue::assertPushed(SendOrderToFrontpadJob::class);
    expect($orderId)->toBeString();
});

it('rejects an operator order that carries a manual discount without a reason', function () {
    Queue::fake();
    $seed = seedCallCenter();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/call-center/orders', [
            'shop_id' => $seed->shopId,
            'items' => [['variation_id' => $seed->variationId, 'quantity' => 1]],
            'customer' => ['phone' => '+380675556677'],
            'payment_method_id' => $seed->cashId,
            'delivery' => ['type' => 'now'],
            'manual' => ['sale' => 10],
        ])
        ->assertStatus(422);

    Queue::assertNothingPushed();
});

// --- Gating ----------------------------------------------------------------

it('forbids call-center endpoints for a user without the section grant', function () {
    $seed = seedCallCenter();
    $user = User::factory()->create();

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/call-center/client-card?shop_id='.$seed->shopId.'&phone=%2B380670000000')
        ->assertStatus(403);

    $this->actingAs($user, 'crm')
        ->postJson('/api/crm/call-center/orders', [
            'shop_id' => $seed->shopId,
            'items' => [['variation_id' => $seed->variationId, 'quantity' => 1]],
            'customer' => ['phone' => '+380675556677'],
            'payment_method_id' => $seed->cashId,
            'delivery' => ['type' => 'now'],
            'manual' => [],
        ])
        ->assertStatus(403);
});

it('allows a user with a call-center grant to use the workstation', function () {
    $seed = seedCallCenter();
    $user = User::factory()->create();
    grantCallCenter($user);

    $this->actingAs($user, 'crm')
        ->postJson('/api/crm/call-center/cart/calc', [
            'shop_id' => $seed->shopId,
            'items' => [['variation_id' => $seed->variationId, 'quantity' => 1]],
        ])
        ->assertOk()
        ->assertJsonPath('result.subtotal', 10000);
});
