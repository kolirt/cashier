<?php

declare(strict_types=1);

use App\Infrastructure\Presentation\Core\Http\Middleware\GuardEnum;
use App\Infrastructure\Presentation\Crm\Http\Controllers;

Route::get('/', fn () => abort(404));

Route::prefix('auth')->group(function () {
    Route::post('login', [Controllers\AuthController::class, 'login']);

    Route::group(['middleware' => 'auth:'.GuardEnum::Crm->value], function () {
        Route::get('me', [Controllers\AuthController::class, 'me']);
        Route::post('logout', [Controllers\AuthController::class, 'logout']);
    });
});

Route::group(['middleware' => 'auth:'.GuardEnum::Crm->value], function () {
    // Permission registry reference for the grants UI.
    Route::get('permissions', [Controllers\UserManagement\PermissionController::class, 'index']);

    // CRM user management (permission guard: section `users`).
    Route::get('users', [Controllers\UserManagement\UserController::class, 'index']);
    Route::post('users', [Controllers\UserManagement\UserController::class, 'store']);
    Route::get('users/{user}', [Controllers\UserManagement\UserController::class, 'show'])->whereUlid('user');
    Route::put('users/{user}', [Controllers\UserManagement\UserController::class, 'update'])->whereUlid('user');
    Route::delete('users/{user}', [Controllers\UserManagement\UserController::class, 'destroy'])->whereUlid('user');
    Route::post('users/{user}/toggle-active', [Controllers\UserManagement\UserController::class, 'toggleActive'])->whereUlid('user');
    Route::get('users/{user}/grants', [Controllers\UserManagement\UserController::class, 'grants'])->whereUlid('user');
    Route::put('users/{user}/grants', [Controllers\UserManagement\UserController::class, 'updateGrants'])->whereUlid('user');

    // Shop management (permission guard: section `shops`, shop-scoped).
    Route::get('shops', [Controllers\ShopManagement\ShopController::class, 'index']);
    Route::post('shops', [Controllers\ShopManagement\ShopController::class, 'store']);
    Route::get('shops/{shop}', [Controllers\ShopManagement\ShopController::class, 'show'])->whereUlid('shop');
    Route::put('shops/{shop}', [Controllers\ShopManagement\ShopController::class, 'update'])->whereUlid('shop');
    Route::delete('shops/{shop}', [Controllers\ShopManagement\ShopController::class, 'destroy'])->whereUlid('shop');
    Route::post('shops/{shop}/toggle-active', [Controllers\ShopManagement\ShopController::class, 'toggleActive'])->whereUlid('shop');

    // Region management (permission guard: section `regions`, shop- or region-scoped).
    Route::get('regions', [Controllers\ShopManagement\RegionController::class, 'index']);
    Route::post('regions', [Controllers\ShopManagement\RegionController::class, 'store']);
    Route::get('regions/{region}', [Controllers\ShopManagement\RegionController::class, 'show'])->whereUlid('region');
    Route::put('regions/{region}', [Controllers\ShopManagement\RegionController::class, 'update'])->whereUlid('region');
    Route::delete('regions/{region}', [Controllers\ShopManagement\RegionController::class, 'destroy'])->whereUlid('region');
    Route::post('regions/{region}/toggle-active', [Controllers\ShopManagement\RegionController::class, 'toggleActive'])->whereUlid('region');

    // City management (permission guard: section `regions` — cities are region geography).
    Route::get('cities', [Controllers\ShopManagement\CityController::class, 'index']);
    Route::post('cities', [Controllers\ShopManagement\CityController::class, 'store']);
    Route::get('cities/{city}', [Controllers\ShopManagement\CityController::class, 'show'])->whereUlid('city');
    Route::put('cities/{city}', [Controllers\ShopManagement\CityController::class, 'update'])->whereUlid('city');
    Route::delete('cities/{city}', [Controllers\ShopManagement\CityController::class, 'destroy'])->whereUlid('city');
    Route::post('cities/{city}/toggle-active', [Controllers\ShopManagement\CityController::class, 'toggleActive'])->whereUlid('city');

    // Street management (permission guard: section `regions` — streets are region geography).
    Route::get('streets', [Controllers\ShopManagement\StreetController::class, 'index']);
    Route::post('streets', [Controllers\ShopManagement\StreetController::class, 'store']);
    Route::get('streets/{street}', [Controllers\ShopManagement\StreetController::class, 'show'])->whereUlid('street');
    Route::put('streets/{street}', [Controllers\ShopManagement\StreetController::class, 'update'])->whereUlid('street');
    Route::delete('streets/{street}', [Controllers\ShopManagement\StreetController::class, 'destroy'])->whereUlid('street');
    Route::post('streets/{street}/toggle-active', [Controllers\ShopManagement\StreetController::class, 'toggleActive'])->whereUlid('street');

    // Zone management (permission guard: section `zones`, scoped via kitchen → region → shop).
    Route::get('zones', [Controllers\ShopManagement\ZoneController::class, 'index']);
    Route::post('zones', [Controllers\ShopManagement\ZoneController::class, 'store']);
    Route::get('zones/{zone}', [Controllers\ShopManagement\ZoneController::class, 'show'])->whereUlid('zone');
    Route::put('zones/{zone}', [Controllers\ShopManagement\ZoneController::class, 'update'])->whereUlid('zone');
    Route::delete('zones/{zone}', [Controllers\ShopManagement\ZoneController::class, 'destroy'])->whereUlid('zone');
    Route::post('zones/{zone}/toggle-active', [Controllers\ShopManagement\ZoneController::class, 'toggleActive'])->whereUlid('zone');

    // Kitchen management (permission guard: section `kitchens`, scoped via region → shop).
    Route::get('kitchens', [Controllers\ShopManagement\KitchenController::class, 'index']);
    Route::post('kitchens', [Controllers\ShopManagement\KitchenController::class, 'store']);
    Route::get('kitchens/{kitchen}', [Controllers\ShopManagement\KitchenController::class, 'show'])->whereUlid('kitchen');
    Route::put('kitchens/{kitchen}', [Controllers\ShopManagement\KitchenController::class, 'update'])->whereUlid('kitchen');
    Route::delete('kitchens/{kitchen}', [Controllers\ShopManagement\KitchenController::class, 'destroy'])->whereUlid('kitchen');
    Route::post('kitchens/{kitchen}/toggle-active', [Controllers\ShopManagement\KitchenController::class, 'toggleActive'])->whereUlid('kitchen');

    // Delivery method management (permission guard: section `delivery-methods`, scoped via region → shop).
    Route::get('delivery-methods', [Controllers\ShopManagement\DeliveryMethodController::class, 'index']);
    Route::post('delivery-methods', [Controllers\ShopManagement\DeliveryMethodController::class, 'store']);
    Route::get('delivery-methods/{deliveryMethod}', [Controllers\ShopManagement\DeliveryMethodController::class, 'show'])->whereUlid('deliveryMethod');
    Route::put('delivery-methods/{deliveryMethod}', [Controllers\ShopManagement\DeliveryMethodController::class, 'update'])->whereUlid('deliveryMethod');
    Route::delete('delivery-methods/{deliveryMethod}', [Controllers\ShopManagement\DeliveryMethodController::class, 'destroy'])->whereUlid('deliveryMethod');
    Route::post('delivery-methods/{deliveryMethod}/toggle-active', [Controllers\ShopManagement\DeliveryMethodController::class, 'toggleActive'])->whereUlid('deliveryMethod');

    // Payment method management (permission guard: section `payment-methods`, scoped via region → shop).
    Route::get('payment-methods', [Controllers\ShopManagement\PaymentMethodController::class, 'index']);
    Route::post('payment-methods', [Controllers\ShopManagement\PaymentMethodController::class, 'store']);
    Route::get('payment-methods/{paymentMethod}', [Controllers\ShopManagement\PaymentMethodController::class, 'show'])->whereUlid('paymentMethod');
    Route::put('payment-methods/{paymentMethod}', [Controllers\ShopManagement\PaymentMethodController::class, 'update'])->whereUlid('paymentMethod');
    Route::delete('payment-methods/{paymentMethod}', [Controllers\ShopManagement\PaymentMethodController::class, 'destroy'])->whereUlid('paymentMethod');
    Route::post('payment-methods/{paymentMethod}/toggle-active', [Controllers\ShopManagement\PaymentMethodController::class, 'toggleActive'])->whereUlid('paymentMethod');

    // Category management (permission guard: section `catalog`, scoped via region → shop).
    Route::get('categories', [Controllers\Catalog\CategoryController::class, 'index']);
    Route::post('categories', [Controllers\Catalog\CategoryController::class, 'store']);
    Route::get('categories/{category}', [Controllers\Catalog\CategoryController::class, 'show'])->whereUlid('category');
    Route::put('categories/{category}', [Controllers\Catalog\CategoryController::class, 'update'])->whereUlid('category');
    Route::delete('categories/{category}', [Controllers\Catalog\CategoryController::class, 'destroy'])->whereUlid('category');
    Route::post('categories/{category}/toggle-active', [Controllers\Catalog\CategoryController::class, 'toggleActive'])->whereUlid('category');

    // Tag management (permission guard: section `catalog`, scoped via region → shop).
    Route::get('tags', [Controllers\Catalog\TagController::class, 'index']);
    Route::post('tags', [Controllers\Catalog\TagController::class, 'store']);
    Route::get('tags/{tag}', [Controllers\Catalog\TagController::class, 'show'])->whereUlid('tag');
    Route::put('tags/{tag}', [Controllers\Catalog\TagController::class, 'update'])->whereUlid('tag');
    Route::delete('tags/{tag}', [Controllers\Catalog\TagController::class, 'destroy'])->whereUlid('tag');
    Route::post('tags/{tag}/toggle-active', [Controllers\Catalog\TagController::class, 'toggleActive'])->whereUlid('tag');

    // Option management (permission guard: section `catalog`, scoped via region → shop).
    Route::get('options', [Controllers\Catalog\OptionController::class, 'index']);
    Route::post('options', [Controllers\Catalog\OptionController::class, 'store']);
    Route::get('options/{option}', [Controllers\Catalog\OptionController::class, 'show'])->whereUlid('option');
    Route::put('options/{option}', [Controllers\Catalog\OptionController::class, 'update'])->whereUlid('option');
    Route::delete('options/{option}', [Controllers\Catalog\OptionController::class, 'destroy'])->whereUlid('option');
    Route::post('options/{option}/toggle-active', [Controllers\Catalog\OptionController::class, 'toggleActive'])->whereUlid('option');

    // Ingredient management (permission guard: section `catalog`, scoped via region → shop).
    Route::get('ingredients', [Controllers\Catalog\IngredientController::class, 'index']);
    Route::post('ingredients', [Controllers\Catalog\IngredientController::class, 'store']);
    Route::get('ingredients/{ingredient}', [Controllers\Catalog\IngredientController::class, 'show'])->whereUlid('ingredient');
    Route::put('ingredients/{ingredient}', [Controllers\Catalog\IngredientController::class, 'update'])->whereUlid('ingredient');
    Route::delete('ingredients/{ingredient}', [Controllers\Catalog\IngredientController::class, 'destroy'])->whereUlid('ingredient');
    Route::post('ingredients/{ingredient}/toggle-active', [Controllers\Catalog\IngredientController::class, 'toggleActive'])->whereUlid('ingredient');

    // Product management (permission guard: section `catalog`, scoped via region → shop).
    Route::get('products', [Controllers\Catalog\ProductController::class, 'index']);
    Route::post('products', [Controllers\Catalog\ProductController::class, 'store']);
    Route::get('products/{product}', [Controllers\Catalog\ProductController::class, 'show'])->whereUlid('product');
    Route::put('products/{product}', [Controllers\Catalog\ProductController::class, 'update'])->whereUlid('product');
    Route::delete('products/{product}', [Controllers\Catalog\ProductController::class, 'destroy'])->whereUlid('product');
    Route::post('products/{product}/toggle-active', [Controllers\Catalog\ProductController::class, 'toggleActive'])->whereUlid('product');

    // Product variation management (permission guard: section `catalog`, scoped via product → region → shop).
    Route::get('product-variations', [Controllers\Catalog\ProductVariationController::class, 'index']);
    Route::post('product-variations', [Controllers\Catalog\ProductVariationController::class, 'store']);
    Route::get('product-variations/{productVariation}', [Controllers\Catalog\ProductVariationController::class, 'show'])->whereUlid('productVariation');
    Route::put('product-variations/{productVariation}', [Controllers\Catalog\ProductVariationController::class, 'update'])->whereUlid('productVariation');
    Route::delete('product-variations/{productVariation}', [Controllers\Catalog\ProductVariationController::class, 'destroy'])->whereUlid('productVariation');
    Route::post('product-variations/{productVariation}/toggle-active', [Controllers\Catalog\ProductVariationController::class, 'toggleActive'])->whereUlid('productVariation');

    // Promotion management (permission guard: section `promo`, scoped via region → shop).
    Route::get('promotions', [Controllers\Promo\PromotionController::class, 'index']);
    Route::post('promotions', [Controllers\Promo\PromotionController::class, 'store']);
    Route::get('promotions/{promotion}', [Controllers\Promo\PromotionController::class, 'show'])->whereUlid('promotion');
    Route::put('promotions/{promotion}', [Controllers\Promo\PromotionController::class, 'update'])->whereUlid('promotion');
    Route::delete('promotions/{promotion}', [Controllers\Promo\PromotionController::class, 'destroy'])->whereUlid('promotion');
    Route::post('promotions/{promotion}/toggle-active', [Controllers\Promo\PromotionController::class, 'toggleActive'])->whereUlid('promotion');

    // Discount management (permission guard: section `promo`, scoped via region → shop).
    Route::get('discounts', [Controllers\Promo\DiscountController::class, 'index']);
    Route::post('discounts', [Controllers\Promo\DiscountController::class, 'store']);
    Route::get('discounts/{discount}', [Controllers\Promo\DiscountController::class, 'show'])->whereUlid('discount');
    Route::put('discounts/{discount}', [Controllers\Promo\DiscountController::class, 'update'])->whereUlid('discount');
    Route::delete('discounts/{discount}', [Controllers\Promo\DiscountController::class, 'destroy'])->whereUlid('discount');
    Route::post('discounts/{discount}/toggle-active', [Controllers\Promo\DiscountController::class, 'toggleActive'])->whereUlid('discount');

    // Promocode management (permission guard: section `promo`, scoped via region → shop).
    Route::get('promocodes', [Controllers\Promo\PromocodeController::class, 'index']);
    Route::post('promocodes', [Controllers\Promo\PromocodeController::class, 'store']);
    Route::get('promocodes/{promocode}', [Controllers\Promo\PromocodeController::class, 'show'])->whereUlid('promocode');
    Route::put('promocodes/{promocode}', [Controllers\Promo\PromocodeController::class, 'update'])->whereUlid('promocode');
    Route::delete('promocodes/{promocode}', [Controllers\Promo\PromocodeController::class, 'destroy'])->whereUlid('promocode');
    Route::post('promocodes/{promocode}/toggle-active', [Controllers\Promo\PromocodeController::class, 'toggleActive'])->whereUlid('promocode');

    // Certificate management (permission guard: section `promo`, scoped via region → shop).
    Route::get('certificates', [Controllers\Promo\CertificateController::class, 'index']);
    Route::post('certificates', [Controllers\Promo\CertificateController::class, 'store']);
    Route::get('certificates/{certificate}', [Controllers\Promo\CertificateController::class, 'show'])->whereUlid('certificate');
    Route::put('certificates/{certificate}', [Controllers\Promo\CertificateController::class, 'update'])->whereUlid('certificate');
    Route::delete('certificates/{certificate}', [Controllers\Promo\CertificateController::class, 'destroy'])->whereUlid('certificate');
    Route::post('certificates/{certificate}/toggle-active', [Controllers\Promo\CertificateController::class, 'toggleActive'])->whereUlid('certificate');

    // Client management (permission guard: section `clients`, per-shop scoped).
    Route::get('clients', [Controllers\Clients\ClientController::class, 'index']);
    Route::post('clients', [Controllers\Clients\ClientController::class, 'store']);
    Route::get('clients/{client}', [Controllers\Clients\ClientController::class, 'show'])->whereUlid('client');
    Route::put('clients/{client}', [Controllers\Clients\ClientController::class, 'update'])->whereUlid('client');
    Route::delete('clients/{client}', [Controllers\Clients\ClientController::class, 'destroy'])->whereUlid('client');
    Route::post('clients/{client}/toggle-active', [Controllers\Clients\ClientController::class, 'toggleActive'])->whereUlid('client');

    // Call center — operator workstation (permission guard: section `call-center`).
    Route::get('call-center/client-card', [Controllers\CallCenter\ClientCardController::class, 'show']);
    Route::post('call-center/cart/calc', [Controllers\CallCenter\CartController::class, 'calc']);
    Route::post('call-center/orders', [Controllers\CallCenter\OrderController::class, 'store']);

    // Client loyalty ledger (permission guard: section `loyalty`, per-shop scoped).
    Route::get('clients/{client}/transactions', [Controllers\Loyalty\ClientBalanceController::class, 'transactions'])->whereUlid('client');
    Route::post('clients/{client}/balances/{balanceType}/credit', [Controllers\Loyalty\ClientBalanceController::class, 'credit'])->whereUlid('client')->whereUlid('balanceType');
    Route::post('clients/{client}/balances/{balanceType}/debit', [Controllers\Loyalty\ClientBalanceController::class, 'debit'])->whereUlid('client')->whereUlid('balanceType');

    // Loyalty program (balance type) management (permission guard: section `loyalty`, scoped via region → shop).
    Route::get('balance-types', [Controllers\Loyalty\BalanceTypeController::class, 'index']);
    Route::post('balance-types', [Controllers\Loyalty\BalanceTypeController::class, 'store']);
    Route::get('balance-types/{balanceType}', [Controllers\Loyalty\BalanceTypeController::class, 'show'])->whereUlid('balanceType');
    Route::put('balance-types/{balanceType}', [Controllers\Loyalty\BalanceTypeController::class, 'update'])->whereUlid('balanceType');
    Route::delete('balance-types/{balanceType}', [Controllers\Loyalty\BalanceTypeController::class, 'destroy'])->whereUlid('balanceType');
    Route::post('balance-types/{balanceType}/toggle-active', [Controllers\Loyalty\BalanceTypeController::class, 'toggleActive'])->whereUlid('balanceType');

    // Order board (permission guard: section `orders`, scoped per shop/region).
    Route::get('orders', [Controllers\Orders\OrderController::class, 'index']);
    Route::get('orders/{order}', [Controllers\Orders\OrderController::class, 'show'])->whereUlid('order');

    // Fiscalization — cash registers (global) + conditions (permission guard:
    // section `fiscal`). Cash registers are not shop-scoped.
    Route::get('cash-registers', [Controllers\Fiscal\CashRegisterController::class, 'index']);
    Route::post('cash-registers', [Controllers\Fiscal\CashRegisterController::class, 'store']);
    Route::get('cash-registers/{register}/privat24/balances', [Controllers\Fiscal\Privat24Controller::class, 'balances'])->whereUlid('register');
    Route::get('cash-registers/{register}/privat24/transactions', [Controllers\Fiscal\Privat24Controller::class, 'transactions'])->whereUlid('register');
    Route::get('cash-registers/{cashRegister}', [Controllers\Fiscal\CashRegisterController::class, 'show'])->whereUlid('cashRegister');
    Route::put('cash-registers/{cashRegister}', [Controllers\Fiscal\CashRegisterController::class, 'update'])->whereUlid('cashRegister');
    Route::delete('cash-registers/{cashRegister}', [Controllers\Fiscal\CashRegisterController::class, 'destroy'])->whereUlid('cashRegister');
    Route::post('cash-registers/{cashRegister}/toggle-active', [Controllers\Fiscal\CashRegisterController::class, 'toggleActive'])->whereUlid('cashRegister');

    Route::get('fiscal-conditions', [Controllers\Fiscal\FiscalConditionController::class, 'index']);
    Route::post('fiscal-conditions', [Controllers\Fiscal\FiscalConditionController::class, 'store']);
    Route::get('fiscal-conditions/{fiscalCondition}', [Controllers\Fiscal\FiscalConditionController::class, 'show'])->whereUlid('fiscalCondition');
    Route::put('fiscal-conditions/{fiscalCondition}', [Controllers\Fiscal\FiscalConditionController::class, 'update'])->whereUlid('fiscalCondition');
    Route::delete('fiscal-conditions/{fiscalCondition}', [Controllers\Fiscal\FiscalConditionController::class, 'destroy'])->whereUlid('fiscalCondition');

    // Order fiscal receipts: status list + manual RETURN.
    Route::get('orders/{order}/receipts', [Controllers\Fiscal\OrderReceiptController::class, 'index'])->whereUlid('order');
    Route::post('orders/{order}/return-receipt', [Controllers\Fiscal\OrderReceiptController::class, 'returnReceipt'])->whereUlid('order');

    // Page management (permission guard: section `content`, per-shop scoped).
    Route::get('pages', [Controllers\Content\PageController::class, 'index']);
    Route::post('pages', [Controllers\Content\PageController::class, 'store']);
    Route::get('pages/{page}', [Controllers\Content\PageController::class, 'show'])->whereUlid('page');
    Route::put('pages/{page}', [Controllers\Content\PageController::class, 'update'])->whereUlid('page');
    Route::delete('pages/{page}', [Controllers\Content\PageController::class, 'destroy'])->whereUlid('page');
    Route::post('pages/{page}/additions/{addition}/files', [Controllers\Content\PageController::class, 'uploadFile'])->whereUlid('page')->whereUlid('addition');

    // Aggregator product-code mappings (permission guard: section `settings`,
    // shop-scoped). Filtered by aggregator + shop_id on the list endpoint.
    Route::get('aggregator-mappings', [Controllers\Aggregators\AggregatorMappingController::class, 'index']);
    Route::post('aggregator-mappings', [Controllers\Aggregators\AggregatorMappingController::class, 'store']);
    Route::put('aggregator-mappings/{mapping}', [Controllers\Aggregators\AggregatorMappingController::class, 'update'])->whereUlid('mapping');
    Route::delete('aggregator-mappings/{mapping}', [Controllers\Aggregators\AggregatorMappingController::class, 'destroy'])->whereUlid('mapping');

    // Per-shop aggregator service-position Frontpad codes (section `settings`).
    Route::get('shops/{shop}/aggregator-settings', [Controllers\Aggregators\ShopAggregatorSettingController::class, 'show'])->whereUlid('shop');
    Route::put('shops/{shop}/aggregator-settings', [Controllers\Aggregators\ShopAggregatorSettingController::class, 'update'])->whereUlid('shop');
});

Route::post('examples', [Controllers\ExampleController::class, 'store']);
